<?php

declare(strict_types=1);

if (!defined('KT_SKIP_BACKGROUND')) {
    define('KT_SKIP_BACKGROUND', true);
}

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once dirname(__DIR__, 2) . '/config/api_mobile.php';

mobileApiCors();

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? 'status'));

function mobileAuthUserPayload(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    $sessionUser = currentUser();
    if (!is_array($sessionUser)) {
        return null;
    }
    $uid = (int)($sessionUser['id'] ?? 0);
    $full = ($uid > 0 ? findUserById($uid) : null) ?? $sessionUser;

    $ads = ($uid > 0 && function_exists('getAdsByUserId')) ? getAdsByUserId($uid) : [];
    $adsActive = 0;
    $adsSold = 0;
    $totalViews = 0;
    foreach ($ads as $ad) {
        $totalViews += (int)($ad['views'] ?? 0);
        if (!empty($ad['is_sold'])) {
            $adsSold++;
        } elseif ((int)($ad['is_active'] ?? 0) === 1) {
            $adsActive++;
        }
    }

    $credits = ($uid > 0 && function_exists('getUserCredits')) ? (int)getUserCredits($uid) : 0;
    $creditsLabel = function_exists('formatCredits') ? formatCredits($credits) : ($credits . ' din');
    $rating = ($uid > 0 && function_exists('getSellerRatingSummary')) ? getSellerRatingSummary($uid) : ['avg' => 0, 'count' => 0];
    $savedSearchesCount = ($uid > 0 && function_exists('getSavedSearchesForUser')) ? count(getSavedSearchesForUser($uid)) : 0;

    $phoneRaw = trim((string)($full['phone'] ?? ''));
    $phoneDisplay = ($phoneRaw !== '' && function_exists('formatPhoneRsDisplay')) ? formatPhoneRsDisplay($phoneRaw) : $phoneRaw;

    $shopSlug = function_exists('userShopSlug')
        ? userShopSlug($full)
        : trim((string)($full['shop_slug'] ?? $full['username'] ?? ''));
    $shopUrl = function_exists('shopUrlForUser')
        ? absoluteUrl(shopUrlForUser($full))
        : absoluteUrl('/izlog/' . rawurlencode($shopSlug));
    $logoRaw = trim((string)($full['shop_logo'] ?? ''));
    $logoUrl = $logoRaw !== '' ? (str_starts_with($logoRaw, 'http') ? $logoRaw : absoluteUrl($logoRaw)) : null;

    $isBusiness = function_exists('isBusinessVerified') && isBusinessVerified($full);
    $businessStatus = function_exists('userBusinessStatus') ? userBusinessStatus($full) : ($isBusiness ? 'verified' : 'none');

    $createdAt = trim((string)($full['created_at'] ?? ''));
    $memberSince = '';
    if ($createdAt !== '' && ($ts = strtotime($createdAt)) !== false) {
        $memberSince = date('m/Y', $ts);
    }

    return [
        'id' => $uid,
        'username' => (string)($full['username'] ?? $sessionUser['username'] ?? ''),
        'name' => trim((string)($full['shop_name'] ?? $full['full_name'] ?? $sessionUser['full_name'] ?? $sessionUser['username'] ?? '')),
        'full_name' => trim((string)($full['full_name'] ?? '')),
        'shop_name' => trim((string)($full['shop_name'] ?? '')),
        'shop_slug' => $shopSlug,
        'shop_url' => $shopUrl,
        'logo_url' => $logoUrl,
        'bio' => trim((string)($full['shop_bio'] ?? '')),
        'phone' => $phoneRaw,
        'phone_display' => $phoneDisplay,
        'email' => (string)($full['email'] ?? ''),
        'location' => trim((string)($full['location'] ?? '')),
        'is_admin' => isAdmin(),
        'verified_phone' => function_exists('isPhoneVerified') ? isPhoneVerified($full) : false,
        'verified_seller' => !empty($full['is_verified']) || !empty($full['verified_seller']) || $isBusiness,
        'is_business' => $isBusiness,
        'business_status' => $businessStatus,
        'credits' => $credits,
        'credits_label' => $creditsLabel,
        'ads_total' => count($ads),
        'ads_active' => $adsActive,
        'ads_sold' => $adsSold,
        'total_views' => $totalViews,
        'rating_avg' => (float)($rating['avg'] ?? 0),
        'rating_count' => (int)($rating['count'] ?? 0),
        'saved_searches_count' => $savedSearchesCount,
        'member_since' => $memberSince,
    ];
}

if ($method === 'GET' || $action === 'status' || $action === 'bootstrap') {
    mobileApiJson([
        'ok' => true,
        'logged_in' => isLoggedIn(),
        'user' => mobileAuthUserPayload(),
        'csrf' => csrfToken(),
        'favorites_count' => count(favoriteIds()),
    ]);
}

if ($method !== 'POST') {
    mobileApiJson(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

if (!verifyCsrf(mobileCsrfFromRequest())) {
    mobileApiJson(['ok' => false, 'error' => 'csrf', 'csrf' => csrfToken()], 403);
}

if ($action === 'update_profile') {
    if (!isLoggedIn()) {
        mobileApiJson(['ok' => false, 'error' => 'auth_required', 'csrf' => csrfToken()], 401);
    }
    $uid = (int)(currentUser()['id'] ?? 0);
    if ($uid <= 0 || !function_exists('patchUser')) {
        mobileApiJson(['ok' => false, 'error' => 'unavailable', 'csrf' => csrfToken()], 500);
    }
    $updates = [];
    if (isset($_POST['full_name'])) {
        $val = mb_substr(trim((string)$_POST['full_name']), 0, 80);
        if ($val !== '') {
            $updates['full_name'] = $val;
        }
    }
    if (isset($_POST['shop_name'])) {
        $updates['shop_name'] = mb_substr(trim((string)$_POST['shop_name']), 0, 80);
    }
    if (isset($_POST['location'])) {
        $updates['location'] = mb_substr(trim((string)$_POST['location']), 0, 80);
    }
    if (isset($_POST['phone'])) {
        $phoneClean = mb_substr(trim((string)$_POST['phone']), 0, 32);
        $updates['phone'] = $phoneClean;
    }
    if (isset($_POST['bio']) || isset($_POST['shop_bio'])) {
        $bioRaw = (string)($_POST['shop_bio'] ?? $_POST['bio'] ?? '');
        $updates['shop_bio'] = mb_substr(trim($bioRaw), 0, 600);
    }
    if ($updates !== []) {
        patchUser($uid, $updates);
        $fresh = findUserById($uid);
        if (is_array($fresh) && function_exists('setSessionUserFromProfile')) {
            setSessionUserFromProfile($fresh);
        }
    }
    mobileApiJson([
        'ok' => true,
        'logged_in' => true,
        'user' => mobileAuthUserPayload(),
        'csrf' => csrfToken(),
        'message' => 'Profil je uspešno sačuvan.',
    ]);
}

if ($action === 'logout') {
    $logoutUserId = (int)(currentUser()['id'] ?? 0);
    if ($logoutUserId > 0) {
        clearRememberLoginForUser($logoutUserId);
    } else {
        clearRememberCookie();
    }
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    mobileApiJson([
        'ok' => true,
        'logged_in' => false,
        'user' => null,
        'csrf' => csrfToken(),
    ]);
}

if ($action === 'login') {
    $username = trim((string)($_POST['username'] ?? $_POST['login'] ?? $_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $rememberMe = !isset($_POST['remember_me']) || !empty($_POST['remember_me']);

    if ($username === '' || $password === '') {
        mobileApiJson(['ok' => false, 'error' => 'missing_credentials', 'csrf' => csrfToken()], 422);
    }

    $user = findUserByUsername($username);
    if (!$user && function_exists('normalizePhoneRs')) {
        $normPhone = normalizePhoneRs($username);
        if ($normPhone !== null && function_exists('findUserByPhone')) {
            $user = findUserByPhone($normPhone);
        }
    }
    if (!$user && filter_var($username, FILTER_VALIDATE_EMAIL)) {
        $lowerEmail = mb_strtolower($username);
        foreach (getAllUsers() as $u) {
            if (mb_strtolower(trim((string)($u['email'] ?? ''))) === $lowerEmail) {
                $user = $u;
                break;
            }
        }
    }
    if (!$user || empty($user['password_hash']) || !password_verify($password, (string)$user['password_hash'])) {
        mobileApiJson(['ok' => false, 'error' => 'invalid_credentials', 'csrf' => csrfToken()], 401);
    }

    if (!empty($user['is_blocked'])) {
        mobileApiJson([
            'ok' => false,
            'error' => 'blocked',
            'message' => 'Ovaj nalog je blokiran.',
            'csrf' => csrfToken(),
        ], 403);
    }

    $isAdminUser = !empty($user['is_admin']) || (($user['username'] ?? '') === 'admin');
    if (!$isAdminUser && function_exists('isPhoneVerified') && !isPhoneVerified($user)) {
        $_SESSION['pending_phone_verify_user_id'] = (int)$user['id'];
        mobileApiJson([
            'ok' => false,
            'error' => 'phone_verify_required',
            'message' => 'Prvo potvrdi broj telefona SMS kodom na sajtu.',
            'csrf' => csrfToken(),
        ], 403);
    }

    session_regenerate_id(true);
    setSessionUserFromProfile($user);
    issueRememberLogin($user, $rememberMe);

    mobileApiJson([
        'ok' => true,
        'logged_in' => true,
        'user' => mobileAuthUserPayload(),
        'csrf' => csrfToken(),
        'favorites_count' => count(favoriteIds()),
    ]);
}

mobileApiJson(['ok' => false, 'error' => 'unknown_action', 'csrf' => csrfToken()], 400);
