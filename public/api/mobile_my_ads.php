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
        $formatted['description'] = (string)($ad['description'] ?? '');
        $formatted['price_raw'] = isset($ad['price']) && is_numeric($ad['price']) ? (int)$ad['price'] : 0;
        $formatted['currency'] = (string)($ad['currency'] ?? 'eur');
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

if ($action === 'quick_edit') {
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
        if (mb_strlen($desc) >= 5) {
            $payload['description'] = $desc;
        }
    }
    if (isset($_POST['condition_state'])) {
        $cond = trim((string)$_POST['condition_state']);
        if ($cond !== '') {
            $payload['condition_state'] = $cond;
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
    saveAd($payload, $adId);
    $fresh = getAdById($adId);
    mobileApiJson([
        'ok' => true,
        'ad' => $fresh ? mobileFormatAdCard($fresh) : null,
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
