<?php

declare(strict_types=1);

function seoSiteName(): string
{
    return (string)(siteSettings()['site_name'] ?? 'KupiTelefon');
}

function seoTruncate(string $text, int $max = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    if ($text === '') {
        return '';
    }
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $max - 1)) . '…';
}

function seoStripRepeatedSiteName(string $text, string $siteName): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    $siteName = trim($siteName);
    if ($text === '' || $siteName === '') {
        return $text;
    }
    $quoted = preg_quote($siteName, '/');
    $previous = null;
    while ($previous !== $text) {
        $previous = $text;
        $text = trim((string)preg_replace('/^(?:' . $quoted . ')\s*[|\-–—:]+\s*/iu', '', $text));
        $text = trim((string)preg_replace('/\s*[|\-–—:]+\s*(?:' . $quoted . ')\s*$/iu', '', $text));
    }
    if (mb_strtolower($text) === mb_strtolower($siteName)) {
        return '';
    }
    return $text;
}

function seoHomeMeta(): array
{
    $name = seoSiteName();
    return [
        'title' => 'Polovni telefoni — Kupovina, prodaja i servis | ' . $name,
        'description' => 'Polovni telefoni i novi uređaji u Srbiji: iPhone, Samsung, Xiaomi i drugi. Uporedi cene, proveri IMEI, zdravlje baterije (BH) i pronađi servis na ' . $name . '.',
        'h1' => 'Polovni telefoni, tableti i servis u Srbiji',
    ];
}

/** Datum za sitemap lastmod (YYYY-MM-DD) iz stvarnog zapisa, nikad "danas" kao zamena. */
function seoLastmodDate(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m) === 1) {
        $year = (int)$m[1];
        $month = (int)$m[2];
        $day = (int)$m[3];
        if ($year >= 2000 && $year <= 2100 && checkdate($month, $day, $year)) {
            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }
    }
    $ts = strtotime($raw);
    if ($ts === false || $ts < strtotime('2000-01-01')) {
        return '';
    }
    return date('Y-m-d', $ts);
}

function seoListingMeta(array $filters = []): array
{
    $name = seoSiteName();
    $parts = [];
    $type = (string)($filters['type'] ?? '');
    $equipmentGroup = trim((string)($filters['equipment_group'] ?? ''));
    $brand = trim((string)($filters['brand'] ?? ''));
    $model = trim((string)($filters['model'] ?? ''));
    $location = trim((string)($filters['location'] ?? ''));
    $deviceType = trim((string)($filters['device_type'] ?? ''));
    $q = trim((string)($filters['q'] ?? ''));

    if ($location !== '' && $brand === '' && $model === '' && $q === '' && $type === '' && $deviceType === '' && $equipmentGroup === '') {
        return [
            'title' => 'Polovni telefoni ' . $location . ' | ' . $name,
            'description' => seoTruncate('Polovni telefoni ' . $location . ': aktuelni oglasi, cene i prodavci. Kupovina i prodaja telefona na ' . $name . '.'),
        ];
    }
    if ($brand !== '' && $model === '' && $location === '' && $q === '' && $type === '' && $deviceType === '' && $equipmentGroup === '') {
        return [
            'title' => 'Polovni telefoni ' . $brand . ' | ' . $name,
            'description' => seoTruncate('Polovni telefoni ' . $brand . ': modeli, memorija, cene i oglasi po gradovima Srbije na ' . $name . '.'),
        ];
    }

    if ($type === 'telefon' && $brand === '' && $model === '' && $location === '' && $q === '' && $deviceType === '' && $equipmentGroup === '') {
        return [
            'title' => 'Polovni telefoni Srbija — Oglasi i cene | ' . $name,
            'description' => seoTruncate('Polovni telefoni u Srbiji: iPhone, Samsung, Xiaomi, Pixel i drugi. Filtriraj po gradu, ceni i zdravlju baterije na ' . $name . '.'),
        ];
    }

    if ($type === 'telefon' || $type === '') {
        // keep broad
    }
    if ($type === 'telefon') {
        $parts[] = 'Telefoni';
    } elseif ($type === 'delovi') {
        $parts[] = $equipmentGroup === 'oprema' ? 'Oprema' : ($equipmentGroup === 'parts' ? 'Delovi' : 'Delovi i oprema');
    } elseif ($type === 'servis') {
        $parts[] = 'Servis';
    }
    if ($deviceType !== '') {
        $labels = allowedDeviceTypes();
        $parts[] = (string)($labels[$deviceType] ?? $deviceType);
    }
    if ($brand !== '') {
        $parts[] = $brand;
    }
    if ($model !== '') {
        $parts[] = $model;
    }
    if ($location !== '') {
        $parts[] = $location;
    }
    if ($q !== '') {
        $parts[] = $q;
    }

    if ($parts === []) {
        return seoHomeMeta();
    }

    $label = implode(' · ', $parts);
    return [
        'title' => $label . ' — ' . $name,
        'description' => seoTruncate('Pregledaj oglase: ' . $label . '. Kupovina, prodaja i servis na ' . $name . '.'),
    ];
}

function seoAdHeadline(array $ad): string
{
    $type = function_exists('getAdType') ? getAdType($ad) : '';
    $brand = trim((string)($ad['brand'] ?? ''));
    $model = trim((string)($ad['model'] ?? ''));
    $storage = trim((string)($ad['storage'] ?? ''));
    if (($type === 'telefon' || $type === '') && $model !== '') {
        $bits = [];
        if ($brand !== '' && $brand !== 'Ostalo' && mb_stripos($model, $brand) !== 0) {
            $bits[] = $brand;
        }
        $bits[] = $model;
        $compactModel = mb_strtolower((string)preg_replace('/\s+/u', '', $model));
        $compactStorage = mb_strtolower((string)preg_replace('/\s+/u', '', $storage));
        if ($storage !== '' && ($compactStorage === '' || !str_contains($compactModel, $compactStorage))) {
            $bits[] = $storage;
        }
        $head = trim(implode(' ', $bits));
        if ($head !== '') {
            return $head;
        }
    }
    $title = function_exists('adDisplayTitle') ? adDisplayTitle($ad) : trim((string)($ad['title'] ?? ''));
    return $title !== '' ? $title : 'Oglas';
}

function seoAdImageAlt(array $ad, int $photoNumber): string
{
    $brand = trim((string)($ad['brand'] ?? ''));
    $model = trim((string)($ad['model'] ?? ''));
    if ($model !== '') {
        $name = ($brand !== '' && $brand !== 'Ostalo' && mb_stripos($model, $brand) !== 0)
            ? $brand . ' ' . $model
            : $model;
    } else {
        $name = seoAdHeadline($ad);
    }
    return $name . ' — slika ' . max(1, $photoNumber);
}

function seoAdMeta(array $ad): array
{
    $name = seoSiteName();
    $headline = seoAdHeadline($ad);
    $location = trim((string)($ad['location'] ?? ''));
    $brand = trim((string)($ad['brand'] ?? ''));
    $priceLabel = function_exists('adCardPriceMainLabel') ? adCardPriceMainLabel($ad) : formatAdPrice($ad);
    $titleParts = array_values(array_filter(
        [$headline, $priceLabel !== '' ? $priceLabel : null, $location !== '' ? $location : null],
        static fn($part) => $part !== null && $part !== ''
    ));
    $title = implode(' · ', $titleParts) . ' | ' . $name;
    $bits = array_filter([$brand, $location, $priceLabel !== '' ? $priceLabel : null]);
    $descSource = trim((string)($ad['description'] ?? ''));
    if (function_exists('sanitizeAdPublicText')) {
        $descSource = sanitizeAdPublicText($descSource);
    }
    if ($descSource === '') {
        $descSource = $headline . ($bits ? ' — ' . implode(', ', $bits) : '');
    } elseif ($priceLabel !== '') {
        // Cena / namera na početku — bolji preview u Viber/FB
        $descSource = $priceLabel . ' · ' . $descSource;
    }
    return [
        'title' => $title,
        'description' => seoTruncate($descSource),
    ];
}

function seoListingHeading(array $filters = []): string
{
    $type = (string)($filters['type'] ?? '');
    $equipmentGroup = trim((string)($filters['equipment_group'] ?? ''));
    $brand = trim((string)($filters['brand'] ?? ''));
    $model = trim((string)($filters['model'] ?? ''));
    $location = trim((string)($filters['location'] ?? ''));

    if ($location !== '' && $brand === '' && $model === '' && $type === '' && $equipmentGroup === '') {
        return 'Polovni telefoni ' . $location;
    }
    if ($brand !== '' && $model === '' && $location === '' && $type === '' && $equipmentGroup === '') {
        return 'Polovni telefoni ' . $brand;
    }

    $subject = match ($type) {
        'delovi' => $equipmentGroup === 'oprema' ? 'Oprema' : ($equipmentGroup === 'parts' ? 'Delovi' : 'Delovi i oprema'),
        'servis' => 'Servis',
        'telefon' => 'Polovni telefoni',
        default => 'Oglasi',
    };
    if ($brand !== '' && $model !== '') {
        $subject = $brand . ' ' . $model;
    } elseif ($brand !== '') {
        $subject = $brand . ' — telefoni i oprema';
    }

    return $subject . ($location !== '' ? ' — ' . $location : '');
}

function seoListingCollectionJsonLd(array $filters, array $ads, string $url, string $description = '', int $limit = 10): array
{
    $items = [];
    $position = 0;
    foreach ($ads as $ad) {
        if ($position >= $limit) {
            break;
        }
        $position++;
        $items[] = [
            '@type' => 'ListItem',
            'position' => $position,
            'url' => absoluteUrl(adUrl($ad)),
            'name' => (string)($ad['title'] ?? 'Oglas'),
        ];
    }

    return array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => seoListingHeading($filters),
        'url' => $url,
        'description' => $description !== '' ? seoTruncate($description) : null,
        'mainEntity' => $items === [] ? null : [
            '@type' => 'ItemList',
            'numberOfItems' => count($ads),
            'itemListElement' => $items,
        ],
    ], static fn($v) => $v !== null && $v !== '');
}

function seoShopMeta(array $user, string $shopName, ?string $categoryName = null): array
{
    $name = seoSiteName();
    $location = trim((string)($user['location'] ?? ''));
    $bio = trim((string)($user['shop_bio'] ?? ''));
    $categoryName = $categoryName !== null ? trim($categoryName) : '';
    if ($categoryName !== '') {
        $desc = $categoryName . ' u izlogu ' . $shopName
            . ($location !== '' ? ' · ' . $location : '')
            . ' na ' . $name . '.';
        return [
            'title' => $categoryName . ' — ' . $shopName . ' — Izlog — ' . $name,
            'description' => seoTruncate($desc),
        ];
    }
    $desc = $bio !== ''
        ? $bio
        : ('Izlog prodavca ' . $shopName . ($location !== '' ? ' iz ' . $location : '') . ' na ' . $name . '.');
    return [
        'title' => $shopName . ' — Izlog — ' . $name,
        'description' => seoTruncate($desc),
    ];
}

function seoStorefrontMeta(array $user, string $shopName): array
{
    $name = seoSiteName();
    $title = trim((string)($user['shop_page_title'] ?? $shopName));
    $tagline = trim((string)($user['shop_page_tagline'] ?? ''));
    $desc = $tagline !== ''
        ? $tagline
        : ('Mini sajt i usluge radnje ' . $shopName . ' na ' . $name . '.');
    return [
        'title' => $title . ' — Usluge — ' . $name,
        'description' => seoTruncate($desc),
    ];
}

function seoOrganizationJsonLd(): array
{
    $name = seoSiteName();
    $site = siteSettings();
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $name,
        'url' => appBaseUrl() . '/',
        'description' => siteTagline(),
    ];
    $email = trim((string)($site['contact_email'] ?? ''));
    $phone = trim((string)($site['contact_phone'] ?? ''));
    if ($email !== '') {
        $data['email'] = $email;
    }
    if ($phone !== '') {
        $data['telephone'] = $phone;
    }
    return $data;
}

function seoWebsiteJsonLd(): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => seoSiteName(),
        'url' => appBaseUrl() . '/',
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => appBaseUrl() . '/index.php?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ];
}

function seoAdJsonLd(array $ad, ?array $seller = null): array
{
    $price = (float)($ad['price'] ?? 0);
    if ($price <= 0 || isAdPriceOpen($ad)) {
        return [];
    }
    $url = absoluteUrl(adUrl($ad));
    $images = [];
    foreach ((array)($ad['images'] ?? []) as $img) {
        if (is_string($img) && $img !== '') {
            $images[] = absoluteUrl($img);
        }
    }
    $availability = !empty($ad['is_sold'])
        ? 'https://schema.org/SoldOut'
        : 'https://schema.org/InStock';

    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => (string)($ad['title'] ?? 'Oglas'),
        'description' => seoTruncate((string)($ad['description'] ?? $ad['title'] ?? ''), 300),
        'url' => $url,
        'sku' => (string)((int)($ad['id'] ?? 0)),
        'category' => (string)($ad['category'] ?? getAdType($ad)),
    ];
    if ($images !== []) {
        $data['image'] = $images;
    }
    $brand = trim((string)($ad['brand'] ?? ''));
    if ($brand !== '') {
        $data['brand'] = ['@type' => 'Brand', 'name' => $brand];
    }
    if ($price > 0 && !isAdPriceOpen($ad)) {
        $condRaw = mb_strtolower(trim((string)($ad['condition_state'] ?? '')));
        $itemCondition = ($condRaw === 'novo' || $condRaw === 'new')
            ? 'https://schema.org/NewCondition'
            : 'https://schema.org/UsedCondition';
        $data['offers'] = [
            '@type' => 'Offer',
            'url' => $url,
            'priceCurrency' => 'EUR',
            'price' => number_format($price, 2, '.', ''),
            'availability' => $availability,
            'itemCondition' => $itemCondition,
        ];
    }
    if ($seller) {
        $isBusinessSeller = (function_exists('storefrontIsActive') && storefrontIsActive($seller))
            || !empty($seller['business_verified'])
            || !empty($seller['is_business'])
            || trim((string)($seller['shop_name'] ?? '')) !== '';
        $data['seller'] = [
            '@type' => $isBusinessSeller ? 'Organization' : 'Person',
            'name' => getSellerShopName($seller, [$ad]),
            'url' => absoluteUrl(shopUrlForUser($seller)),
        ];
    }
    return $data;
}

/**
 * @param list<array{name:string,url:string}> $items
 */
function seoBreadcrumbJsonLd(array $items): array
{
    $list = [];
    $pos = 0;
    foreach ($items as $item) {
        $name = trim((string)($item['name'] ?? ''));
        $url = trim((string)($item['url'] ?? ''));
        if ($name === '' || $url === '') {
            continue;
        }
        $pos++;
        $list[] = [
            '@type' => 'ListItem',
            'position' => $pos,
            'name' => $name,
            'item' => $url,
        ];
    }
    if ($list === []) {
        return [];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list,
    ];
}

/**
 * @param list<array{q:string,a:string}> $items
 */
function seoFaqJsonLd(array $items): array
{
    $entities = [];
    foreach ($items as $item) {
        $q = trim((string)($item['q'] ?? ''));
        $a = trim((string)($item['a'] ?? ''));
        if ($q === '' || $a === '') {
            continue;
        }
        $entities[] = [
            '@type' => 'Question',
            'name' => $q,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $a,
            ],
        ];
    }
    if ($entities === []) {
        return [];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $entities,
    ];
}

function seoStorefrontJsonLd(array $user, string $shopName): array
{
    $url = absoluteUrl(storefrontUrlForUser($user));
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        'name' => trim((string)($user['shop_page_title'] ?? $shopName)),
        'url' => $url,
        'description' => seoTruncate((string)($user['shop_page_tagline'] ?? $user['shop_page_description'] ?? $shopName), 300),
    ];
    $phone = trim((string)($user['phone'] ?? ''));
    $email = trim((string)($user['shop_page_contact_email'] ?? $user['email'] ?? ''));
    $address = trim((string)($user['shop_page_address'] ?? ''));
    $city = trim((string)($user['location'] ?? ''));
    if ($phone !== '') {
        $data['telephone'] = $phone;
    }
    if ($email !== '') {
        $data['email'] = $email;
    }
    if ($address !== '' || $city !== '') {
        $data['address'] = [
            '@type' => 'PostalAddress',
            'streetAddress' => $address !== '' ? $address : null,
            'addressLocality' => $city !== '' ? $city : null,
            'addressCountry' => 'RS',
        ];
        $data['address'] = array_filter($data['address'], static fn($v) => $v !== null && $v !== '');
    }
    $cover = trim((string)($user['shop_page_cover'] ?? ''));
    $logo = userShopLogoUrl($user);
    if ($cover !== '') {
        $data['image'] = absoluteUrl($cover);
    } elseif ($logo !== '') {
        $data['image'] = absoluteUrl($logo);
    }
    return $data;
}

function seoGuideHubMeta(): array
{
    $name = seoSiteName();
    return [
        'title' => 'Vodiči za kupovinu i servis telefona — ' . $name,
        'description' => seoTruncate('Praktični vodiči za bezbednu kupovinu telefona, proveru uređaja i odluke oko servisa.'),
    ];
}

function seoGuideMeta(array $guide): array
{
    $name = seoSiteName();
    $title = trim((string)($guide['seo_title'] ?? ''));
    if ($title === '') {
        $title = trim((string)($guide['title'] ?? 'Vodič')) . ' — ' . $name;
    }
    $description = trim((string)($guide['seo_description'] ?? ''));
    if ($description === '') {
        $description = trim((string)($guide['excerpt'] ?? ''));
    }
    return [
        'title' => $title,
        'description' => seoTruncate($description !== '' ? $description : 'Vodič na ' . $name . '.', 170),
    ];
}

function seoGuideJsonLd(array $guide): array
{
    $url = absoluteUrl(guideUrl($guide));
    $author = findUserById((int)($guide['author_id'] ?? 0));
    $authorName = $author ? (string)($author['full_name'] ?? $author['username'] ?? seoSiteName()) : seoSiteName();
    $image = trim((string)($guide['og_image'] ?? ''));
    return array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => (string)($guide['title'] ?? 'Vodič'),
        'description' => seoTruncate((string)($guide['excerpt'] ?? ''), 220),
        'url' => $url,
        'datePublished' => (string)($guide['published_at'] ?? $guide['created_at'] ?? ''),
        'dateModified' => (string)($guide['updated_at'] ?? $guide['published_at'] ?? ''),
        'author' => [
            '@type' => 'Person',
            'name' => $authorName,
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => seoSiteName(),
            'url' => appBaseUrl() . '/',
        ],
        'image' => $image !== '' ? absoluteUrl($image) : null,
    ], static fn($v) => $v !== null && $v !== '');
}

/**
 * @param list<array{href:string,label:string}> $links
 * @param list<array> $similarAds
 */
function renderPublicStatusPage(
    int $status,
    string $heading,
    string $message,
    array $links = [],
    array $similarAds = [],
    string $similarHeading = 'Slični oglasi'
): void {
    http_response_code($status);
    $pageTitle = $heading . ' — ' . seoSiteName();
    $pageDescription = seoTruncate($message);
    $robotsMeta = 'noindex,follow';
    $activePage = 'oglasi';
    $showSearch = true;
    $bodyClass = 'page-status';
    $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $canonicalUrl = absoluteUrl($path === '' ? '/' : $path);
    $statusSimilarAds = $similarAds;
    require dirname(__DIR__) . '/public/partials/layout-start.php';
    require dirname(__DIR__) . '/public/partials/status-page.php';
    require dirname(__DIR__) . '/public/partials/layout-end.php';
}

function seoJsonLdScript(array $payload): string
{
    if ($payload === []) {
        return '';
    }
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json) || $json === '') {
        return '';
    }
    return '<script type="application/ld+json">' . $json . '</script>';
}
