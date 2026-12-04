<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$legacyPath = rtrim($requestPath, '/') ?: '/';
if (
    in_array($legacyPath, ['/index.php', '/oglas.php', '/izlog_ocene.php'], true)
    || preg_match('#^/oglas/\d+#', $legacyPath) === 1
) {
    if (seoTryLegacyRedirect($legacyPath, $_SERVER['REQUEST_METHOD'] ?? 'GET')) {
        exit;
    }
}

$cleanListingRedirect = listingRequestCleanRedirect((string)($_SERVER['REQUEST_URI'] ?? '/'));
if ($cleanListingRedirect !== null) {
    header('Location: ' . $cleanListingRedirect, true, 301);
    exit;
}

// Radi i bez nginx rewrite pravila: nepoznate putanje stižu ovde preko try_files.
$blogTarget = guideLegacyBlogTarget(rtrim($requestPath, '/') ?: '/');
if ($blogTarget !== null && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    header('Location: ' . $blogTarget, true, 301);
    exit;
}
if (preg_match('#^/vodici/?$#', $requestPath) === 1) {
    require __DIR__ . '/vodici.php';
    exit;
}
if (preg_match('#^/vodic/([^/]+)/?$#', $requestPath, $guideMatch) === 1) {
    $_GET['slug'] = rawurldecode((string)$guideMatch[1]);
    require __DIR__ . '/vodic.php';
    exit;
}
if (preg_match('#^/provera-imei/?$#', $requestPath) === 1) {
    require __DIR__ . '/provera-imei.php';
    exit;
}
if (preg_match('#^/(prijava|login)/?$#', $requestPath) === 1) {
    require __DIR__ . '/login.php';
    exit;
}
if (preg_match('#^/(registracija|registracij|register)/?$#', $requestPath) === 1) {
    require __DIR__ . '/register.php';
    exit;
}
if (preg_match('#^/(postavi-oglas|dodaj-oglas)/?$#', $requestPath) === 1) {
    require __DIR__ . '/ad_form.php';
    exit;
}
if (preg_match('#^/procena/?$#', $requestPath) === 1) {
    require __DIR__ . '/procena.php';
    exit;
}
if (preg_match('#^/cene-polovnih-telefona/?$#', $requestPath) === 1) {
    require __DIR__ . '/cene.php';
    exit;
}
if (preg_match('#^/koliko-vredi-moj-telefon/?$#', $requestPath) === 1) {
    require __DIR__ . '/koliko-vredi.php';
    exit;
}
if ($requestPath === '/servis-telefona' || $requestPath === '/servis-telefona/') {
    $_GET['tip'] = 'service';
    require __DIR__ . '/servisi.php';
    exit;
}
if (preg_match('#^/servis-telefona/([^/]+)/?$#', $requestPath, $serviceMatch) === 1) {
    $_GET['city'] = rawurldecode((string)$serviceMatch[1]);
    $_GET['tip'] = 'service';
    require __DIR__ . '/servisi.php';
    exit;
}
if ($requestPath === '/prodavnice-telefona' || $requestPath === '/prodavnice-telefona/') {
    $_GET['tip'] = 'shop';
    require __DIR__ . '/servisi.php';
    exit;
}
if (preg_match('#^/prodavnice-telefona/([^/]+)/?$#', $requestPath, $shopMatch) === 1) {
    $_GET['city'] = rawurldecode((string)$shopMatch[1]);
    $_GET['tip'] = 'shop';
    require __DIR__ . '/servisi.php';
    exit;
}
if (preg_match('#^/sitemap(?:-(pages|oglasi|landing|katalog|servisi|izlozi))?\.xml$#', $requestPath, $sitemapMatch) === 1) {
    $_GET['part'] = $sitemapMatch[1] ?? 'index';
    require __DIR__ . '/sitemap.php';
    exit;
}
if (preg_match('#^/katalog/?$#', $requestPath) === 1 || $requestPath === '/katalog.php') {
    require __DIR__ . '/katalog.php';
    exit;
}
if (preg_match('#^/katalog/([^/]+)/([^/]+)/([^/]+)/?$#', $requestPath, $catalogCityMatch) === 1) {
    $_GET['brand_slug'] = rawurldecode((string)$catalogCityMatch[1]);
    $_GET['model_slug'] = rawurldecode((string)$catalogCityMatch[2]);
    $_GET['city_slug'] = rawurldecode((string)$catalogCityMatch[3]);
    require __DIR__ . '/katalog.php';
    exit;
}
if (preg_match('#^/katalog/([^/]+)/([^/]+)/?$#', $requestPath, $catalogMatch) === 1) {
    $_GET['brand_slug'] = rawurldecode((string)$catalogMatch[1]);
    $_GET['model_slug'] = rawurldecode((string)$catalogMatch[2]);
    require __DIR__ . '/katalog.php';
    exit;
}
if (preg_match('#^/kako-radi/?$#', $requestPath) === 1) {
    require __DIR__ . '/kako-radi.php';
    exit;
}
if (preg_match('#^/privatnost/?$#', $requestPath) === 1) {
    require __DIR__ . '/privatnost.php';
    exit;
}
if (preg_match('#^/uslovi/?$#', $requestPath) === 1) {
    require __DIR__ . '/uslovi.php';
    exit;
}

$cfg = categoriesConfig();
$settings = siteSettings();
$landing = resolveListingLandingFromPath($requestPath);
$statusLinks = [
    ['href' => '/', 'label' => 'Početna'],
    ['href' => '/oglasi', 'label' => 'Svi oglasi'],
    ['href' => '/servisi', 'label' => 'Servisi po gradu'],
    ['href' => isLoggedIn() ? '/postavi-oglas' : '/prijava', 'label' => 'Besplatno postavljanje oglasa'],
];
if (is_array($landing) && !empty($landing['invalid'])) {
    renderPublicStatusPage(
        404,
        'Stranica nije pronađena',
        'Tražena adresa ne postoji. Pogledaj oglase, servise po gradu ili se vrati na početnu.',
        $statusLinks
    );
    exit;
}
$frontPath = rtrim($requestPath, '/') ?: '/';
$isPublicFront = $frontPath === '/'
    || $frontPath === '/index.php'
    || $frontPath === '/oglasi'
    || str_starts_with($requestPath, '/oglasi/');
if (!$isPublicFront) {
    renderPublicStatusPage(
        404,
        'Stranica nije pronađena',
        'Tražena adresa ne postoji. Pogledaj oglase, servise po gradu ili se vrati na početnu.',
        $statusLinks
    );
    exit;
}
$search = trim((string)($_GET['q'] ?? ''));
$brand = trim((string)($_GET['brand'] ?? ''));
$model = trim((string)($_GET['model'] ?? ''));
$location = trim((string)($_GET['location'] ?? ''));
$maxPrice = trim((string)($_GET['max_price'] ?? ''));
$minPrice = trim((string)($_GET['min_price'] ?? ''));
$condition = trim((string)($_GET['condition'] ?? ''));
$categoryGroup = trim((string)($_GET['category_group'] ?? ''));
$type = trim((string)($_GET['type'] ?? ''));
$deviceType = trim((string)($_GET['device_type'] ?? ''));
$equipmentGroup = trim((string)($_GET['equipment_group'] ?? ''));
$equipmentType = trim((string)($_GET['equipment_type'] ?? ''));
$minBattery = trim((string)($_GET['min_battery'] ?? ''));
$listingType = trim((string)($_GET['listing_type'] ?? ''));
$schema = adFormSchema();
if (!in_array($type, ['telefon', 'delovi', 'servis'], true)) {
    $type = '';
}
if (!in_array($listingType, ['sell', 'buy', 'trade'], true)) {
    $listingType = '';
}
if ($deviceType !== '' && !in_array($deviceType, allowedDeviceTypes(), true)) {
    $deviceType = '';
}
if (!in_array($equipmentGroup, ['parts', 'oprema'], true)) {
    $equipmentGroup = '';
}
$allowedEquipTypes = array_map('strval', $schema['equipment_types'] ?? []);
if ($equipmentType !== '' && !in_array($equipmentType, $allowedEquipTypes, true)) {
    $equipmentType = '';
}
if ($minBattery !== '' && !in_array($minBattery, ['85', '90', '95', '100'], true)) {
    $minBattery = '';
}
if (is_array($landing) && !empty($landing['filters'])) {
    $landingFilters = (array)$landing['filters'];
    if (!empty($landingFilters['brand'])) {
        $brand = (string)$landingFilters['brand'];
    }
    if (!empty($landingFilters['model'])) {
        $model = (string)$landingFilters['model'];
    }
    if (!empty($landingFilters['location'])) {
        $location = (string)$landingFilters['location'];
    }
    if (!empty($landingFilters['type'])) {
        $type = (string)$landingFilters['type'];
    }
    if (!empty($landingFilters['equipment_group'])) {
        $equipmentGroup = (string)$landingFilters['equipment_group'];
    }
}
// Filter forma šalje browse_cat (Telefoni/Delovi/Oprema/Servis)
if (array_key_exists('browse_cat', $_GET)) {
    $mapped = browseCategoryToFilters(trim((string)$_GET['browse_cat']));
    $type = $mapped['type'];
    $equipmentGroup = $mapped['equipment_group'];
}
if ($equipmentGroup !== '' && $type === '') {
    $type = 'delovi';
}
if ($equipmentType !== '' && $type === '') {
    $type = 'delovi';
}
if ($equipmentType !== '' && in_array($equipmentType, equipmentPartsTypes(), true)) {
    $equipmentGroup = 'parts';
} elseif ($equipmentType !== '' && in_array($equipmentType, equipmentOpremaTypes(), true)) {
    $equipmentGroup = 'oprema';
}
if ($minBattery !== '' && $type === '') {
    $type = 'telefon';
}
// Ne prikazuj tip uređaja / nameru van konteksta
if ($type === 'servis') {
    $listingType = '';
    $condition = '';
    $deviceType = '';
} elseif ($type === 'delovi') {
    $deviceType = '';
}
$sort = trim((string)($_GET['sort'] ?? 'newest'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(1, (int)$settings['items_per_page']);

$filters = [
    'q' => $search,
    'brand' => $brand,
    'model' => $model,
    'location' => $location,
    'max_price' => $maxPrice,
    'min_price' => $minPrice,
    'condition' => $condition,
    'category_group' => $categoryGroup,
    'device_type' => $deviceType,
    'equipment_group' => $equipmentGroup,
    'equipment_type' => $equipmentType,
    'min_battery' => $minBattery,
    'listing_type' => $listingType,
    'types' => $type !== '' ? [$type] : [],
    'sort' => $sort,
];

$allAds = getPublicAds($filters);
$seoSourceAds = $allAds;
$seoAdCount = count($allAds);
$maxPerUser = (int)($settings['max_ads_per_user_homepage'] ?? 0);
if ($maxPerUser > 0) {
    $allAds = limitAdsPerUser($allAds, $maxPerUser);
}
$resultsTotal = count($allAds);
$hasFilters = $search !== '' || $brand !== '' || $model !== '' || $location !== '' || $condition !== '' || $type !== '' || $listingType !== '' || $deviceType !== '' || $equipmentGroup !== '' || $equipmentType !== '' || $minBattery !== '' || $minPrice !== '' || $maxPrice !== '' || $categoryGroup !== '';
$maxPromoted = max(1, (int)$settings['max_promoted_ads']);
$promotedAds = [];
if (!empty($settings['show_promoted_section']) && $page === 1 && !$hasFilters) {
    $promotedAds = array_values(array_filter(getPublicAds(['sort' => 'newest']), static fn($a) => isAdTopActive($a) && empty($a['is_sold'])));
    if ($maxPerUser > 0) {
        $promotedAds = limitAdsPerUser($promotedAds, $maxPerUser);
    }
    $promotedAds = array_slice($promotedAds, 0, $maxPromoted);
}
$feedAds = $allAds;
if ($promotedAds !== [] && $page === 1) {
    $promoIds = array_fill_keys(array_map(static fn($a) => (int)($a['id'] ?? 0), $promotedAds), true);
    $feedAds = array_values(array_filter($allAds, static fn($a) => !isset($promoIds[(int)($a['id'] ?? 0)])));
}
$pagination = paginateAds($feedAds, $page, $perPage);
$ads = $pagination['items'];

$allFilterParams = array_filter([
    'q' => $search,
    'brand' => $brand,
    'model' => $model,
    'location' => $location,
    'max_price' => $maxPrice,
    'min_price' => $minPrice,
    'condition' => $condition,
    'category_group' => $categoryGroup,
    'device_type' => $deviceType,
    'equipment_group' => $equipmentGroup,
    'equipment_type' => $equipmentType,
    'min_battery' => $minBattery,
    'listing_type' => $listingType,
    'type' => $type,
    'sort' => $sort !== 'newest' ? $sort : '',
], static fn($v) => $v !== '');

$queryBase = $allFilterParams;

if (is_array($landing) && !empty($landing['filters'])) {
    foreach (['type', 'brand', 'model', 'location', 'equipment_group'] as $landingKey) {
        if (!empty($landing['filters'][$landingKey])) {
            unset($queryBase[$landingKey]);
        }
    }
}

$seoFacetFilters = [
    'q' => $search,
    'brand' => $brand,
    'model' => $model,
    'location' => $location,
    'type' => $type,
    'device_type' => $deviceType,
    'equipment_group' => $equipmentGroup,
];
$seoMeta = seoListingMeta($seoFacetFilters, [
    'count' => $seoAdCount,
]);
$pageTitle = $seoMeta['title'];
$pageDescription = $seoMeta['description'];
$listingHasExtra = $search !== '' || $minPrice !== '' || $maxPrice !== '' || $condition !== '' || $categoryGroup !== '' || $deviceType !== '' || $equipmentType !== '' || $minBattery !== '' || $listingType !== '';
if (!$listingHasExtra && is_array($landing)) {
    foreach (['q', 'min_price', 'max_price', 'condition', 'category_group', 'device_type', 'equipment_type', 'min_battery', 'listing_type', 'browse_cat'] as $variantKey) {
        if (trim((string)($_GET[$variantKey] ?? '')) !== '') {
            $listingHasExtra = true;
            break;
        }
    }
    foreach (['type', 'brand', 'model', 'location', 'equipment_group'] as $facetKey) {
        if (trim((string)($_GET[$facetKey] ?? '')) !== '' && empty($landing['filters'][$facetKey])) {
            $listingHasExtra = true;
            break;
        }
    }
} elseif (!$listingHasExtra && !is_array($landing)) {
    $listingHasExtra = $queryBase !== [];
}
$seoDecision = listingSeoDecision([
    'landing' => is_array($landing) ? $landing : null,
    'filters' => [
        'type' => $type,
        'brand' => $brand,
        'model' => $model,
        'location' => $location,
        'equipment_group' => $equipmentGroup,
    ],
    'ads' => $seoSourceAds,
    'page' => $page,
    'sort' => $sort,
    'has_extra' => $listingHasExtra,
]);
$canonicalUrl = absoluteUrl((string)$seoDecision['canonical_path']);
$robotsMeta = (string)$seoDecision['robots'];
if ((string)$seoDecision['title_suffix'] !== '') {
    $pageTitle = seoAppendPageSuffix($pageTitle, $page);
}
$landingHeading = '';
$listingIntro = '';
$listingSectionHeading = seoListingSectionHeading([
    'type' => $type,
    'brand' => $brand,
    'model' => $model,
    'location' => $location,
    'equipment_group' => $equipmentGroup,
]);
if (is_array($landing)) {
    $landingFacets = (array)($landing['filters'] ?? []);
    $headingFilters = $landingFacets !== [] ? $landingFacets : ['type' => $type];
    $landingHeading = seoListingHeading($headingFilters);
    if ($robotsMeta === '') {
        $listingIntro = seoListingIntro($headingFilters, $seoSourceAds);
    }
    $crumbs = [['name' => 'Početna', 'url' => '/']];
    if ($type !== '' || $brand !== '' || $location !== '') {
        $crumbs[] = ['name' => 'Telefoni', 'url' => '/oglasi/telefoni'];
    }
    if ($brand !== '') {
        $crumbs[] = ['name' => $brand, 'url' => listingLandingPath(['brand' => $brand])];
    }
    if ($location !== '') {
        $cityFilters = $brand !== '' ? ['brand' => $brand, 'location' => $location] : ['location' => $location];
        $crumbs[] = ['name' => $location, 'url' => listingLandingPath($cityFilters)];
    }
    $jsonLd = [
        seoListingCollectionJsonLd(
            $headingFilters,
            $allAds,
            $canonicalUrl,
            $pageDescription
        ),
        seoBreadcrumbJsonLd($crumbs),
    ];
}
if (!is_array($landing) && $queryBase === [] && $page === 1 && $sort === 'newest') {
    $jsonLd = [seoOrganizationJsonLd(), seoWebsiteJsonLd()];
    $pageTitle = seoHomeMeta()['title'];
    $pageDescription = seoHomeMeta()['description'];
}
$catalogRedirect = '';
$onlyBrandModel = $brand !== '' && $model !== '' && $search === '' && $location === '' && $type === ''
    && $deviceType === '' && $condition === '' && $minPrice === '' && $maxPrice === ''
    && $sort === 'newest' && $page === 1;
if ($onlyBrandModel) {
    $catalogRedirect = listingCatalogRedirectTarget($brand, $model);
}
if ($catalogRedirect !== '' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . $catalogRedirect, true, 301);
    exit;
}
$showHomeIntro = $queryBase === [] && !is_array($landing);
$listBasePath = '/oglasi';
if (is_array($landing) && !empty($landing['path'])) {
    $listBasePath = (string)$landing['path'];
} elseif ($queryBase === [] && !is_array($landing)) {
    $listBasePath = '/';
}
$activePage = 'oglasi';
$searchValue = $search;

// LCP: prva listing slika (ili prvi TOP oglas) — preload + eager
$lcpAd = $promotedAds[0] ?? ($ads[0] ?? null);
$lcpThumb = $lcpAd ? adPrimaryListingThumb($lcpAd) : null;
if ($lcpThumb) {
    $preloadImage = $lcpThumb;
}

$typeLabels = [
    'telefon' => 'Telefoni',
    'delovi' => 'Delovi',
    'servis' => 'Servis',
];
$equipmentGroupLabels = [
    'parts' => 'Delovi',
    'oprema' => 'Oprema',
];
$activeFilterCount = 0;
foreach ([$brand, $model, $location, $condition, $type, $listingType, $deviceType, $equipmentGroup, $equipmentType, $minBattery, $minPrice, $maxPrice, $categoryGroup] as $fv) {
    if ($fv !== '') {
        $activeFilterCount++;
    }
}
$resetFiltersUrl = $search !== '' ? ('/oglasi?' . http_build_query(['q' => $search])) : '/oglasi';
$resetAllUrl = '/';
$activeChips = [];
$chipDefs = [];
$listingTypeLabels = [
    'sell' => 'Prodajem',
    'buy' => 'Tražim',
    'trade' => 'Zamena',
];
if ($search !== '') {
    $chipDefs[] = ['key' => 'q', 'value' => $search, 'label' => 'Pretraga: ' . $search];
}
if ($equipmentGroup !== '') {
    $chipDefs[] = ['key' => 'equipment_group', 'value' => $equipmentGroup, 'label' => $equipmentGroupLabels[$equipmentGroup] ?? $equipmentGroup, 'also_unset' => ['type']];
} elseif ($type !== '') {
    $chipDefs[] = ['key' => 'type', 'value' => $type, 'label' => $typeLabels[$type] ?? $type];
}
$chipDefs = array_merge($chipDefs, [
    ['key' => 'listing_type', 'value' => $listingType, 'label' => $listingTypeLabels[$listingType] ?? $listingType],
    ['key' => 'device_type', 'value' => $deviceType, 'label' => (string)($schema['device_types'][$deviceType] ?? $deviceType)],
    ['key' => 'equipment_type', 'value' => $equipmentType, 'label' => $equipmentType],
    ['key' => 'min_battery', 'value' => $minBattery, 'label' => $minBattery !== '' ? ('BH ' . $minBattery . '%+') : ''],
    ['key' => 'brand', 'value' => $brand, 'label' => $brand],
    ['key' => 'model', 'value' => $model, 'label' => $model],
    ['key' => 'category_group', 'value' => $categoryGroup, 'label' => $categoryGroup],
    ['key' => 'location', 'value' => $location, 'label' => $location],
    ['key' => 'condition', 'value' => $condition, 'label' => $condition],
]);
foreach ($chipDefs as $chip) {
    if ($chip['value'] === '') {
        continue;
    }
    $params = $allFilterParams;
    unset($params[$chip['key']], $params['page']);
    foreach ((array)($chip['also_unset'] ?? []) as $extraKey) {
        unset($params[$extraKey]);
    }
    $qs = buildFilterQuery($params);
    $activeChips[] = [
        'label' => $chip['label'],
        'href' => $qs !== '' ? ('/oglasi?' . $qs) : '/',
    ];
}
if ($minPrice !== '' || $maxPrice !== '') {
    $priceLabel = ($minPrice !== '' ? $minPrice : '0') . '–' . ($maxPrice !== '' ? $maxPrice . '€' : '…€');
    if ($minPrice !== '' && $maxPrice === '') {
        $priceLabel = 'od ' . $minPrice . '€';
    } elseif ($minPrice === '' && $maxPrice !== '') {
        $priceLabel = 'do ' . $maxPrice . '€';
    }
    $params = $allFilterParams;
    unset($params['min_price'], $params['max_price'], $params['page']);
    $qs = buildFilterQuery($params);
    $activeChips[] = [
        'label' => $priceLabel,
        'href' => $qs !== '' ? ('/oglasi?' . $qs) : '/',
    ];
}

// Predlozi filtera po nameri upita (npr. „lcd 15 pro“ → Samo delovi)
$searchIntentHints = [];
if ($search !== '') {
    $searchIntent = searchQueryIntent(searchTokens($search));
    $hintParams = $queryBase;
    unset($hintParams['page'], $hintParams['browse_cat']);
    $qLower = mb_strtolower($search);

    if ($searchIntent === 'parts') {
        $wantOprema = (bool)preg_match('/\b(maska|futrola|case|punjač|punjac|charger|kabl|cable|slušalice|airpods)\b/u', $qLower)
            && !preg_match('/\b(lcd|oled|ekran|displej|screen|baterija|flex|deo|delovi)\b/u', $qLower);

        if ($wantOprema) {
            if ($equipmentGroup !== 'oprema') {
                $params = array_merge($hintParams, ['type' => 'delovi', 'equipment_group' => 'oprema']);
                unset($params['device_type']);
                $qs = buildFilterQuery($params);
                $searchIntentHints[] = [
                    'label' => 'Samo oprema',
                    'href' => $listBasePath . ($qs !== '' ? ('?' . $qs) : ''),
                ];
            }
        } elseif (!($type === 'delovi' && $equipmentGroup === 'parts')) {
            $params = array_merge($hintParams, ['type' => 'delovi', 'equipment_group' => 'parts']);
            unset($params['device_type']);
            $qs = buildFilterQuery($params);
            $searchIntentHints[] = [
                'label' => 'Samo delovi',
                'href' => $listBasePath . ($qs !== '' ? ('?' . $qs) : ''),
            ];
        }
    } elseif ($searchIntent === 'phone' && $type !== 'telefon') {
        $params = array_merge($hintParams, ['type' => 'telefon']);
        unset($params['equipment_group'], $params['device_type']);
        $qs = buildFilterQuery($params);
        $searchIntentHints[] = [
            'label' => 'Samo telefoni',
            'href' => $listBasePath . ($qs !== '' ? ('?' . $qs) : ''),
        ];
    } elseif ($searchIntent === 'service' && $type !== 'servis') {
        $params = array_merge($hintParams, ['type' => 'servis']);
        unset($params['equipment_group'], $params['device_type'], $params['brand'], $params['model']);
        $qs = buildFilterQuery($params);
        $searchIntentHints[] = [
            'label' => 'Samo servis',
            'href' => $listBasePath . ($qs !== '' ? ('?' . $qs) : ''),
        ];
    }
}

if ($search !== '') {
    facebookPixelPageEvent('Search', [
        'search_string' => $search,
        'content_category' => $type !== '' ? $type : 'all',
    ]);
    googleTagPageEvent('search', [
        'search_term' => $search,
        'content_category' => $type !== '' ? $type : 'all',
    ]);
}

require __DIR__ . '/partials/layout-start.php';

$homeCats = [
    [
        'type' => 'telefon',
        'equipment_group' => '',
        'label' => 'Telefoni',
        'class' => 'is-phone',
        'icon' => '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect x="10" y="6" width="18" height="32" rx="3" fill="none" stroke="currentColor" stroke-width="2.4"/><rect x="20" y="12" width="18" height="32" rx="3" fill="currentColor" opacity=".92"/><rect x="25" y="16" width="8" height="2.2" rx="1" fill="#fff" opacity=".9"/></svg>',
    ],
    [
        'type' => 'delovi',
        'equipment_group' => 'parts',
        'label' => 'Delovi',
        'class' => 'is-parts',
        'icon' => '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><rect x="8" y="8" width="14" height="26" rx="2" fill="none" stroke="currentColor" stroke-width="2.3"/><path d="M28 14h12v6H28zm2 10h8v14h-8z" fill="currentColor"/><circle cx="15" cy="37" r="2.2" fill="currentColor"/></svg>',
    ],
    [
        'type' => 'delovi',
        'equipment_group' => 'oprema',
        'label' => 'Oprema',
        'class' => 'is-gear',
        'icon' => '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><path d="M14 10h12a3 3 0 0 1 3 3v22a3 3 0 0 1-3 3H14a3 3 0 0 1-3-3V13a3 3 0 0 1 3-3z" fill="none" stroke="currentColor" stroke-width="2.3"/><path d="M30 18h10.5a2.5 2.5 0 0 1 2.5 2.5V24H46v6h-3v3.5a2.5 2.5 0 0 1-2.5 2.5H30" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"/><path d="M30 22h8v10h-8z" fill="currentColor"/></svg>',
    ],
    [
        'type' => 'servis',
        'equipment_group' => '',
        'label' => 'Servis',
        'class' => 'is-service',
        'icon' => '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><path d="M18 11a7 7 0 0 1 9 6.2L36 26.2 31.2 31 22.4 22.2A7 7 0 1 1 18 11Z" fill="currentColor"/><path d="M14 33.5 20.5 27l3.8 3.8-6.5 6.5H14v-3.8Z" fill="currentColor" opacity=".9"/><rect x="29" y="10" width="3.2" height="14" rx="1.2" transform="rotate(45 30.6 17)" fill="currentColor"/></svg>',
    ],
];
?>

<div class="home-cat-wrap">
    <?php if ($showHomeIntro): ?>
        <h1 class="visually-hidden">Polovni telefoni, tableti i servis u Srbiji</h1>
    <?php endif; ?>
    <nav class="home-cat-tiles" aria-label="Kategorije">
        <?php foreach ($homeCats as $cat):
            $catHref = listingLandingPath([
                'type' => $cat['type'],
                'equipment_group' => $cat['equipment_group'],
            ]);
            $isActive = $type === $cat['type']
                && (($cat['equipment_group'] === '' && $equipmentGroup === '')
                    || $equipmentGroup === $cat['equipment_group']);
        ?>
            <a class="home-cat-tile <?= h($cat['class']) ?><?= $isActive ? ' is-active' : '' ?>" href="<?= h($catHref) ?>">
                <span class="home-cat-tile-icon"><?= $cat['icon'] ?></span>
                <span class="home-cat-tile-label"><?= h($cat['label']) ?></span>
            </a>
        <?php endforeach; ?>
        <a class="home-cat-tile is-estimate" href="/procena">
            <span class="home-cat-tile-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg>
            </span>
            <span class="home-cat-tile-label">Procena</span>
        </a>
    </nav>
</div>

<div class="main-wrap">
    <aside class="sidebar">
        <form method="GET" action="/oglasi" class="filter-box filter-panel" data-filter-form>
            <div class="filter-head">
                <span>Filteri</span>
                <?php if ($activeFilterCount > 0): ?>
                    <a class="filter-reset-link" href="<?= h($resetFiltersUrl) ?>">Poništi</a>
                <?php endif; ?>
            </div>
            <div class="filter-body">
                <?php $filterLayout = 'sidebar'; require __DIR__ . '/partials/filter-fields.php'; ?>
            </div>
            <div class="filter-panel-actions">
                <button class="filter-apply" type="submit">Primeni filtere</button>
            </div>
        </form>
    </aside>

    <main class="content">
        <?php if ($landingHeading !== ''): ?>
            <header class="listing-landing-head">
                <h1 class="listing-landing-title"><?= h($landingHeading) ?></h1>
                <p class="listing-landing-sub"><?= h($pageDescription) ?></p>
                <?php if ($listingIntro !== ''): ?>
                    <p class="listing-intro"><?= h($listingIntro) ?></p>
                <?php endif; ?>
            </header>
        <?php endif; ?>
        <div class="listing-controls">
            <div class="results-meta">
                <span class="results-count"><strong data-results-count data-results-total="<?= (int)$resultsTotal ?>"><?= (int)$resultsTotal ?></strong> oglasa</span>
                <?php if ($hasFilters): ?>
                    <?php if (isLoggedIn()): ?>
                        <form method="POST" action="/nalog.php" class="save-search-form">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="save_search">
                            <input type="hidden" name="q" value="<?= h($search) ?>">
                            <input type="hidden" name="brand" value="<?= h($brand) ?>">
                            <input type="hidden" name="model" value="<?= h($model) ?>">
                            <input type="hidden" name="location" value="<?= h($location) ?>">
                            <input type="hidden" name="condition" value="<?= h($condition) ?>">
                            <input type="hidden" name="type" value="<?= h($type) ?>">
                            <input type="hidden" name="listing_type" value="<?= h($listingType) ?>">
                            <input type="hidden" name="device_type" value="<?= h($deviceType) ?>">
                            <input type="hidden" name="equipment_group" value="<?= h($equipmentGroup) ?>">
                            <input type="hidden" name="equipment_type" value="<?= h($equipmentType) ?>">
                            <input type="hidden" name="min_battery" value="<?= h($minBattery) ?>">
                            <input type="hidden" name="min_price" value="<?= h($minPrice) ?>">
                            <input type="hidden" name="max_price" value="<?= h($maxPrice) ?>">
                            <input type="hidden" name="category_group" value="<?= h($categoryGroup) ?>">
                            <input type="hidden" name="alert_enabled" value="1">
                            <button class="results-save-link" type="submit">Sačuvaj pretragu</button>
                        </form>
                    <?php else: ?>
                        <?php $saveNext = (string)($_SERVER['REQUEST_URI'] ?? '/oglasi'); ?>
                        <a class="results-save-link" href="/prijava?next=<?= rawurlencode($saveNext) ?>">Sačuvaj pretragu</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="listing-toolbar">
                <button class="mobile-filter-btn" type="button" data-open-filters aria-expanded="false" aria-controls="filter-drawer">
                    Filteri<?php if ($activeFilterCount > 0): ?> <span class="filter-btn-badge"><?= (int)$activeFilterCount ?></span><?php endif; ?>
                </button>
                <form method="GET" class="sort-bar" aria-label="Sortiranje">
                    <?php foreach ($queryBase as $k => $v): if ($k === 'sort' || $k === 'page') continue; ?>
                        <input type="hidden" name="<?= h($k) ?>" value="<?= h((string)$v) ?>">
                    <?php endforeach; ?>
                    <label class="sort-bar-label" for="listing-sort">Sortiraj</label>
                    <select class="sort-select" id="listing-sort" name="sort" onchange="this.form.submit()">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Najnovije</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Cena rastuće</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Cena opadajuće</option>
                    </select>
                </form>
                <div class="view-toggle" data-view-toggle aria-label="Prikaz oglasa">
                    <button type="button" class="view-toggle-btn active" data-view="list" title="Lista" aria-label="Lista" aria-pressed="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M4 6h16v2H4zm0 5h16v2H4zm0 5h16v2H4z"/></svg>
                    </button>
                    <button type="button" class="view-toggle-btn" data-view="grid" title="Mreža" aria-label="Mreža" aria-pressed="false">
                        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M4 4h7v7H4zm9 0h7v7h-7zM4 13h7v7H4zm9 0h7v7h-7z"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <?php if ($activeChips !== [] || $searchIntentHints !== []): ?>
            <div class="active-filters" aria-label="Filteri pretrage">
                <?php if ($searchIntentHints !== []): ?>
                    <span class="search-intent-label">Predlog:</span>
                    <?php foreach ($searchIntentHints as $hint): ?>
                        <a class="search-intent-chip" href="<?= h($hint['href']) ?>"><?= h($hint['label']) ?></a>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php foreach ($activeChips as $chip): ?>
                    <a class="active-filter-chip" href="<?= h($chip['href']) ?>" aria-label="Ukloni filter: <?= h($chip['label']) ?>"><?= h($chip['label']) ?> <span aria-hidden="true">×</span></a>
                <?php endforeach; ?>
                <?php if ($activeChips !== []): ?>
                    <a class="active-filter-clear" href="<?= h($resetAllUrl) ?>">Poništi sve</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($promotedAds && $page === 1 && !$hasFilters): ?>
            <div class="promo-section">
                <div class="promo-section-head">⭐ Istaknuti oglasi</div>
                <div class="listings compact-list">
                    <?php foreach ($promotedAds as $pi => $ad): ?>
                        <?php $cardImgPriority = $pi < 2; require __DIR__ . '/partials/ad-card.php'; $cardImgPriority = false; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <h2 class="listing-section-title"><?= h($listingSectionHeading) ?></h2>
        <?php if ($ads !== []): ?>
            <div class="listings view-list" data-listings>
                <?php foreach ($ads as $ai => $ad): ?>
                    <?php $cardImgPriority = $ai < 3 && $promotedAds === []; require __DIR__ . '/partials/ad-card.php'; $cardImgPriority = false; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="empty-state<?= ($ads === [] && $promotedAds === []) ? ' visible' : '' ?>" role="status">
            <p class="empty-state-title">Nema oglasa za izabranu kombinaciju filtera.</p>
            <p class="empty-state-sub">Pokušaj da ukloniš neki filter ili postavi oglas da tražiš uređaj.</p>
            <div class="empty-state-actions">
                <a class="btn-sm btn-sm-primary" href="<?= h($resetAllUrl) ?>">Poništi sve filtere</a>
                <a class="btn-sm" href="<?= isLoggedIn() ? '/postavi-oglas' : '/prijava' ?>">+ Postavi oglas</a>
            </div>
        </div>

        <?php if ($pagination['pages'] > 1): ?>
            <nav class="pagination" aria-label="Stranice rezultata">
                <?php if ($pagination['page'] > 1): ?>
                    <?php
                    $prevPage = (int)$pagination['page'] - 1;
                    $prevQuery = $queryBase;
                    if ($prevPage > 1) {
                        $prevQuery['page'] = $prevPage;
                    }
                    $prevHref = $listBasePath . ($prevQuery !== [] ? ('?' . buildFilterQuery($prevQuery)) : '');
                    ?>
                    <a class="btn-sm" href="<?= h($prevHref) ?>">← Prethodna</a>
                <?php endif; ?>
                <span class="pagination-info">Strana <?= (int)$pagination['page'] ?> od <?= (int)$pagination['pages'] ?></span>
                <?php if ($pagination['page'] < $pagination['pages']): ?>
                    <?php $nextHref = $listBasePath . '?' . buildFilterQuery(array_merge($queryBase, ['page' => (int)$pagination['page'] + 1])); ?>
                    <a class="btn-sm btn-sm-primary" href="<?= h($nextHref) ?>">Sledeća →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>
</div>

<div class="filter-overlay"></div>
<div id="filter-drawer" class="filter-drawer" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="filter-drawer-title">
    <form method="GET" action="/oglasi" class="filter-drawer-form" data-filter-form>
        <div class="filter-drawer-handle" aria-hidden="true"></div>
        <div class="filter-drawer-head">
            <h3 id="filter-drawer-title">Filteri</h3>
            <div class="filter-drawer-head-actions">
                <?php if ($activeFilterCount > 0): ?>
                    <a class="filter-reset-link" href="<?= h($resetFiltersUrl) ?>">Poništi sve</a>
                <?php endif; ?>
                <button class="filter-drawer-close" type="button" data-close-filters aria-label="Zatvori">×</button>
            </div>
        </div>
        <div class="filter-drawer-body">
            <?php $filterLayout = 'drawer'; require __DIR__ . '/partials/filter-fields.php'; ?>
        </div>
        <div class="filter-drawer-footer">
            <?php if ($activeFilterCount > 0): ?>
                <a class="filter-drawer-reset" href="<?= h($resetFiltersUrl) ?>">Poništi</a>
            <?php endif; ?>
            <button class="filter-apply" type="submit">Primeni filtere</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
