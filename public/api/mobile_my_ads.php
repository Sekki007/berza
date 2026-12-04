<?php

declare(strict_types=1);

if (!defined('KT_SKIP_BACKGROUND')) {
    define('KT_SKIP_BACKGROUND', true);
}

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once dirname(__DIR__, 2) . '/config/api_mobile.php';

mobileApiCors();

if (!isLoggedIn()) {
    mobileApiJson(['ok' => false, 'error' => 'auth_required', 'csrf' => csrfToken()], 401);
}

$userId = (int)(currentUser()['id'] ?? 0);
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'GET') {
    $filter = trim((string)($_GET['filter'] ?? 'all'));
    $q = mb_strtolower(trim((string)($_GET['q'] ?? '')));
    $brand = trim((string)($_GET['brand'] ?? ''));
    $type = trim((string)($_GET['type'] ?? ''));
    $sort = trim((string)($_GET['sort'] ?? 'newest'));

    $all = getAdsByUserId($userId);
    usort($all, static fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));

    $active = [];
    $sold = [];
    $inactive = [];
    $totalViews = 0;
    $brandsSeen = [];

    foreach ($all as $ad) {
        $totalViews += (int)($ad['views'] ?? 0);
        $b = trim((string)($ad['brand'] ?? ''));
        if ($b !== '' && !isset($brandsSeen[mb_strtolower($b)])) {
            $brandsSeen[mb_strtolower($b)] = $b;
        }
        if (!empty($ad['is_sold'])) {
            $sold[] = $ad;
        } elseif ((int)($ad['is_active'] ?? 0) === 1) {
            $active[] = $ad;
        } else {
            $inactive[] = $ad;
        }
    }

    $ads = match ($filter) {
        'active' => $active,
        'sold' => $sold,
        'inactive' => $inactive,
        default => $all,
    };

    if ($q !== '') {
        $ads = array_values(array_filter($ads, static function (array $ad) use ($q): bool {
            $hay = mb_strtolower(
                (string)($ad['title'] ?? '') . ' '
                . (string)($ad['brand'] ?? '') . ' '
                . (string)($ad['model'] ?? '') . ' '
                . (string)($ad['storage'] ?? '') . ' '
                . (string)($ad['location'] ?? '')
            );
            return str_contains($hay, $q);
        }));
    }
    if ($brand !== '') {
        $ads = array_values(array_filter(
            $ads,
            static fn(array $ad): bool => strcasecmp(trim((string)($ad['brand'] ?? '')), $brand) === 0
        ));
    }
    if ($type !== '') {
        $ads = array_values(array_filter(
            $ads,
            static fn(array $ad): bool => getAdType($ad) === $type
        ));
    }

    if ($sort === 'views_desc') {
        usort($ads, static fn($a, $b) => (int)($b['views'] ?? 0) <=> (int)($a['views'] ?? 0));
    } elseif ($sort === 'views_asc') {
        usort($ads, static fn($a, $b) => (int)($a['views'] ?? 0) <=> (int)($b['views'] ?? 0));
    } elseif ($sort === 'price_asc') {
        usort($ads, static fn($a, $b) => (float)($a['price'] ?? 9999999) <=> (float)($b['price'] ?? 9999999));
    } elseif ($sort === 'price_desc') {
        usort($ads, static fn($a, $b) => (float)($b['price'] ?? 0) <=> (float)($a['price'] ?? 0));
    }

    $items = [];
    foreach ($ads as $ad) {
        $formatted = mobileFormatAdCard($ad);
        $rawImgs = array_values(array_filter(array_map('strval', (array)($ad['images'] ?? [])), static fn($p) => $p !== ''));
        $imgUrls = array_values(array_map(static fn(string $p): string => function_exists('absoluteUrl') ? absoluteUrl(str_starts_with($p,'http')?$p:('/'.ltrim($p,'/'))) : $p, $rawImgs));
        $formatted['images'] = $rawImgs;
        $formatted['images_urls'] = $imgUrls;
        $formatted['description'] = (string)($ad['description'] ?? '');
        $formatted['price_raw'] = isset($ad['price']) && is_numeric($ad['price']) ? (int)$ad['price'] : 0;
        $formatted['currency'] = (string)($ad['currency'] ?? 'eur');
        $formatted['contact_phone'] = (string)($ad['contact_phone'] ?? '');
        $items[] = $formatted;
    }

    $brandsList = array_values($brandsSeen);
    sort($brandsList, SORT_NATURAL | SORT_FLAG_CASE);

    mobileApiJson([
        'ok' => true,
        'items' => $items,
        'counts' => [
            'all' => count($all),
            'active' => count($active),
            'sold' => count($sold),
            'inactive' => count($inactive),
            'total_views' => $totalViews,
        ],
        'brands' => $brandsList,
        'renewal_credits' => function_exists('adRenewalCredits') ? adRenewalCredits() : 0,
        'user_credits' => function_exists('getUserCredits') ? getUserCredits($userId) : 0,
        'csrf' => csrfToken(),
    ]);
}

if ($method !== 'POST') {
    mobileApiJson(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

if (!verifyCsrf(mobileCsrfFromRequest())) {
    mobileApiJson(['ok' => false, 'error' => 'csrf', 'csrf' => csrfToken()], 403);
}

$action = trim((string)($_POST['action'] ?? ''));
$adId = (int)($_POST['ad_id'] ?? $_POST['id'] ?? 0);
$ad = $adId > 0 ? getAdById($adId) : null;
if (!$ad || (int)($ad['created_by'] ?? 0) !== $userId) {
    mobileApiJson(['ok' => false, 'error' => 'not_found', 'csrf' => csrfToken()], 404);
}

if ($action === 'toggle_sold' && function_exists('toggleAdSold')) {
    $result = toggleAdSold($adId, $userId);
    $fresh = getAdById($adId);
    mobileApiJson([
        'ok' => $result !== null,
        'sold' => (bool)$result,
        'ad' => $fresh ? mobileFormatAdCard($fresh) : null,
        'csrf' => csrfToken(),
    ]);
}

if ($action === 'toggle_active') {
    $nextActive = ((int)($ad['is_active'] ?? 0) === 1) ? 0 : 1;
    $payload = $ad;
    $payload['is_active'] = $nextActive;
    if ($nextActive === 1) {
        $payload['is_sold'] = 0;
    }
    saveAd($payload, $adId);
    $fresh = getAdById($adId);
    mobileApiJson([
        'ok' => true,
        'active' => $nextActive === 1,
        'ad' => $fresh ? mobileFormatAdCard($fresh) : null,
        'csrf' => csrfToken(),
    ]);
}

if ($action === 'quick_edit' || $action === 'full_edit') {
    $payload = $ad;
    if (isset($_POST['title'])) {
        $title = mb_substr(trim((string)$_POST['title']), 0, 120);
        if (mb_strlen($title) < 3) {
            mobileApiJson(['ok' => false, 'error' => 'validation', 'message' => 'Naslov mora imati bar 3 karaktera.', 'csrf' => csrfToken()], 422);
        }
        $payload['title'] = $title;
    }
    if (isset($_POST['description'])) {
        $desc = trim((string)$_POST['description']);
        if ($desc !== '') {
            $payload['description'] = $desc;
        }
    }
    if (isset($_POST['condition_state'])) {
        $cond = trim((string)$_POST['condition_state']);
        if ($cond !== '') {
            $payload['condition_state'] = $cond;
        }
    }
    if (isset($_POST['storage'])) {
        $payload['storage'] = mb_substr(trim((string)$_POST['storage']), 0, 32);
    }
    if (isset($_POST['location'])) {
        $loc = mb_substr(trim((string)$_POST['location']), 0, 80);
        if ($loc !== '') {
            $payload['location'] = $loc;
        }
    }
    if (isset($_POST['contact_phone'])) {
        $payload['contact_phone'] = mb_substr(trim((string)$_POST['contact_phone']), 0, 40);
    }
    if (isset($_POST['battery_health'])) {
        $bhRaw = preg_replace('/[^\d]/', '', (string)$_POST['battery_health']);
        if ($bhRaw !== '' && (int)$bhRaw >= 50 && (int)$bhRaw <= 100) {
            $payload['battery_health'] = (int)$bhRaw;
            $payload['battery_unknown'] = false;
        } elseif ($bhRaw === '') {
            $payload['battery_health'] = null;
        }
    }
    if (isset($_POST['price_type'])) {
        $pt = trim((string)$_POST['price_type']);
        if ($pt === 'negotiable' || $pt === 'open') {
            $payload['price_type'] = 'negotiable';
            $payload['price'] = null;
        } else {
            $payload['price_type'] = 'fixed';
            $rawP = preg_replace('/[^\d]/', '', (string)($_POST['price'] ?? ''));
            $payload['price'] = $rawP !== '' ? (int)$rawP : null;
        }
    } elseif (isset($_POST['price'])) {
        $rawP = preg_replace('/[^\d]/', '', (string)$_POST['price']);
        if ($rawP !== '' && (int)$rawP > 0) {
            $payload['price'] = (int)$rawP;
            $payload['price_type'] = 'fixed';
        }
    }
    if (isset($_POST['currency'])) {
        $cur = strtolower(trim((string)$_POST['currency']));
        if (in_array($cur, ['eur', 'rsd'], true)) {
            $payload['currency'] = $cur;
        }
    }

    // Normalizuj $_FILES['images'] ako je poslat pojedinačan fajl
    if (isset($_FILES['images']) && !is_array($_FILES['images']['name'] ?? null) && trim((string)($_FILES['images']['name'] ?? '')) !== '') {
        $_FILES['images'] = [
            'name' => [$_FILES['images']['name']],
            'type' => [$_FILES['images']['type'] ?? ''],
            'tmp_name' => [$_FILES['images']['tmp_name'] ?? ''],
            'error' => [$_FILES['images']['error'] ?? UPLOAD_ERR_NO_FILE],
            'size' => [$_FILES['images']['size'] ?? 0],
        ];
    }

    $uploadedNew = [];
    if (isset($_FILES['images']) && function_exists('handleAdImageUploads')) {
        $uploadedNew = handleAdImageUploads($adId, []);
    }

    $orderJson = trim((string)($_POST['images_order_json'] ?? ''));
    if ($orderJson !== '') {
        $orderList = json_decode($orderJson, true);
        if (is_array($orderList)) {
            $existingAllowed = array_flip(array_map('strval', (array)($ad['images'] ?? [])));
            $finalImages = [];
            foreach ($orderList as $entry) {
                if (!is_array($entry)) continue;
                $kind = (string)($entry['kind'] ?? '');
                if ($kind === 'existing') {
                    $path = (string)($entry['path'] ?? '');
                    if ($path !== '' && isset($existingAllowed[$path])) {
                        $finalImages[] = $path;
                    }
                } elseif ($kind === 'new') {
                    $newIdx = (int)($entry['index'] ?? -1);
                    if ($newIdx >= 0 && isset($uploadedNew[$newIdx])) {
                        $finalImages[] = $uploadedNew[$newIdx];
                    }
                }
                if (count($finalImages) >= 8) break;
            }
            $payload['images'] = $finalImages;
        }
    } elseif ($uploadedNew !== []) {
        $payload['images'] = array_slice(array_merge(array_values((array)($ad['images'] ?? [])), $uploadedNew), 0, 8);
    }

    if (isset($payload['images']) && is_array($payload['images'])) {
        $_POST['keep_images'] = array_values($payload['images']);
        $_POST['image_order'] = array_values($payload['images']);
    }
    unset($_FILES['images']);

    saveAd($payload, $adId);
    $fresh = getAdById($adId);
    $freshCard = $fresh ? mobileFormatAdCard($fresh) : null;
    if (is_array($fresh) && is_array($freshCard)) {
        $rawImgs = array_values(array_filter(array_map('strval', (array)($fresh['images'] ?? [])), static fn($p) => $p !== ''));
        $freshCard['images'] = $rawImgs;
        $freshCard['images_urls'] = array_values(array_map(static fn(string $p): string => function_exists('absoluteUrl') ? absoluteUrl(str_starts_with($p,'http')?$p:('/'.ltrim($p,'/'))) : $p, $rawImgs));
        $freshCard['description'] = (string)($fresh['description'] ?? '');
        $freshCard['price_raw'] = isset($fresh['price']) && is_numeric($fresh['price']) ? (int)$fresh['price'] : 0;
        $freshCard['currency'] = (string)($fresh['currency'] ?? 'eur');
        $freshCard['contact_phone'] = (string)($fresh['contact_phone'] ?? '');
    }
    mobileApiJson([
        'ok' => true,
        'ad' => $freshCard,
        'message' => 'Oglas je uspešno izmenjen.',
        'csrf' => csrfToken(),
    ]);
}

if ($action === 'renew') {
    if (function_exists('renewAdPaid')) {
        $res = renewAdPaid($adId, $userId);
        if (is_array($res) && !empty($res['ok'])) {
            $fresh = getAdById($adId);
            mobileApiJson([
                'ok' => true,
                'cost' => (int)($res['cost'] ?? 0),
                'ad' => $fresh ? mobileFormatAdCard($fresh) : null,
                'user_credits' => function_exists('getUserCredits') ? getUserCredits($userId) : 0,
                'message' => 'Oglas je obnovljen i vraćen među najnovije!',
                'csrf' => csrfToken(),
            ]);
        }
        if (is_array($res) && ($res['error'] ?? '') === 'credits') {
            mobileApiJson([
                'ok' => false,
                'error' => 'credits',
                'message' => 'Nemaš dovoljno kredita za obnovu oglasa.',
                'csrf' => csrfToken(),
            ], 402);
        }
    } elseif (function_exists('renewAd') && renewAd($adId, $userId)) {
        $fresh = getAdById($adId);
        mobileApiJson([
            'ok' => true,
            'cost' => 0,
            'ad' => $fresh ? mobileFormatAdCard($fresh) : null,
            'message' => 'Oglas je obnovljen!',
            'csrf' => csrfToken(),
        ]);
    }
    mobileApiJson(['ok' => false, 'error' => 'renew_failed', 'message' => 'Obnova trenutno nije moguća.', 'csrf' => csrfToken()], 400);
}

if ($action === 'delete') {
    $ok = function_exists('deleteAdById') ? deleteAdById($adId) : false;
    mobileApiJson([
        'ok' => $ok,
        'deleted' => $ok,
        'message' => $ok ? 'Oglas je trajno obrisan.' : 'Brisanje nije uspelo.',
        'csrf' => csrfToken(),
    ], $ok ? 200 : 500);
}

mobileApiJson(['ok' => false, 'error' => 'unknown_action', 'csrf' => csrfToken()], 400);
