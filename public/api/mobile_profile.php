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

function mobileProfileUserView(int $userId): array
{
    $u = findUserById($userId) ?? [];
    return [
        'id' => $userId,
        'username' => (string)($u['username'] ?? ''),
        'full_name' => (string)($u['full_name'] ?? ''),
        'email' => (string)($u['email'] ?? ''),
        'phone' => (string)($u['phone'] ?? ''),
        'location' => (string)($u['location'] ?? ''),
        'account_type' => (string)($u['account_type'] ?? 'private'),
        'shop_name' => (string)($u['shop_name'] ?? ''),
        'shop_bio' => (string)($u['shop_bio'] ?? ''),
        'shop_slug' => (string)($u['shop_slug'] ?? ''),
    ];
}

if ($method === 'GET') {
    mobileApiJson([
        'ok' => true,
        'profile' => mobileProfileUserView($userId),
        'cities' => function_exists('getCities') ? getCities() : [],
        'csrf' => csrfToken(),
    ]);
}

if ($method !== 'POST') {
    mobileApiJson(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

if (!verifyCsrf(mobileCsrfFromRequest())) {
    mobileApiJson(['ok' => false, 'error' => 'csrf', 'csrf' => csrfToken()], 403);
}

$action = trim((string)($_POST['action'] ?? 'update_profile'));

if ($action === 'change_password') {
    $currentPass = (string)($_POST['current_password'] ?? '');
    $newPass = (string)($_POST['new_password'] ?? '');
    $confirmPass = (string)($_POST['new_password_confirm'] ?? '');
    $freshUser = findUserById($userId);

    if (!$freshUser || !password_verify($currentPass, (string)($freshUser['password_hash'] ?? ''))) {
        mobileApiJson(['ok' => false, 'error' => 'Trenutna lozinka nije tačna.', 'csrf' => csrfToken()], 422);
    }
    if (strlen($newPass) < 6) {
        mobileApiJson(['ok' => false, 'error' => 'Nova lozinka mora imati najmanje 6 karaktera.', 'csrf' => csrfToken()], 422);
    }
    if ($newPass !== $confirmPass) {
        mobileApiJson(['ok' => false, 'error' => 'Nova lozinka i potvrda se ne poklapaju.', 'csrf' => csrfToken()], 422);
    }
    if (!updateUserPassword($userId, $newPass)) {
        mobileApiJson(['ok' => false, 'error' => 'Promena lozinke nije uspela.', 'csrf' => csrfToken()], 500);
    }
    mobileApiJson([
        'ok' => true,
        'message' => 'Lozinka je uspešno promenjena.',
        'csrf' => csrfToken(),
    ]);
}

$phoneInput = trim((string)($_POST['phone'] ?? ''));
if ($phoneInput !== '' && normalizePhoneRs($phoneInput) === null) {
    mobileApiJson(['ok' => false, 'error' => 'Unesi validan srpski mobilni broj (npr. 06x xxx xxxx).', 'csrf' => csrfToken()], 422);
}

$existing = findUserById($userId) ?? [];
$accountType = trim((string)($_POST['account_type'] ?? ($existing['account_type'] ?? 'private'))) === 'business' ? 'business' : 'private';

$ok = updateUserProfile($userId, [
    'full_name' => trim((string)($_POST['full_name'] ?? '')),
    'phone' => $phoneInput,
    'email' => trim((string)($_POST['email'] ?? ($existing['email'] ?? ''))),
    'shop_name' => trim((string)($_POST['shop_name'] ?? ($existing['shop_name'] ?? ''))),
    'shop_bio' => trim((string)($_POST['shop_bio'] ?? ($existing['shop_bio'] ?? ''))),
    'shop_slug' => trim((string)($_POST['shop_slug'] ?? ($existing['shop_slug'] ?? ''))),
    'location' => trim((string)($_POST['location'] ?? '')),
    'account_type' => $accountType,
    'business_kind' => (string)($existing['business_kind'] ?? ''),
    'pib' => (string)($existing['pib'] ?? ''),
]);

if (!$ok) {
    mobileApiJson(['ok' => false, 'error' => 'Profil nije ažuriran. Proveri unete podatke ili URL izloga.', 'csrf' => csrfToken()], 422);
}

mobileApiJson([
    'ok' => true,
    'profile' => mobileProfileUserView($userId),
    'message' => 'Profil je uspešno ažuriran.',
    'csrf' => csrfToken(),
]);
