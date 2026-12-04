<?php

declare(strict_types=1);

if (!defined('KT_SKIP_BACKGROUND')) {
    define('KT_SKIP_BACKGROUND', true);
}

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
require_once dirname(__DIR__, 2) . '/config/api_mobile.php';

mobileApiCors();

$user = isLoggedIn() ? currentUser() : null;
$userId = (int)($user['id'] ?? 0);
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

$servicesOut = [];
foreach (imeiEnabledServices() as $srv) {
    $servicesOut[] = [
        'key' => (string)($srv['key'] ?? ''),
        'label' => (string)($srv['label'] ?? ''),
        'credits' => (int)($srv['credits'] ?? 0),
        'din' => (int)($srv['din'] ?? 0),
    ];
}
$freeRemaining = $userId > 0 ? chargeableImeiFreeChecksRemaining($userId) : 0;
$userCredits = $userId > 0 && function_exists('getUserCredits') ? getUserCredits($userId) : 0;

if ($method === 'GET') {
    mobileApiJson([
        'ok' => true,
        'services' => $servicesOut,
        'free_remaining' => $freeRemaining,
        'user_credits' => $userCredits,
        'dhru_ready' => $userId > 0 && imeiCheckDhruConfigured(),
        'csrf' => csrfToken(),
    ]);
}

if ($method !== 'POST') {
    mobileApiJson(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

if (!verifyCsrf(mobileCsrfFromRequest())) {
    mobileApiJson(['ok' => false, 'error' => 'csrf', 'csrf' => csrfToken()], 403);
}

$imei = normalizeImei((string)($_POST['imei'] ?? ''));
if (!isValidImei($imei)) {
    mobileApiJson(['ok' => false, 'error' => 'Unesi ispravan IMEI od 15 cifara.', 'csrf' => csrfToken()], 422);
}

$servicesRaw = trim((string)($_POST['services'] ?? ''));
$selectedKeys = $servicesRaw !== ''
    ? normalizeRequestedImeiServiceKeys(array_filter(array_map('trim', explode(',', $servicesRaw))))
    : [];

$check = checkImeiModel($imei);
if (empty($check['ok']) || !is_array($check['result'] ?? null)) {
    mobileApiJson([
        'ok' => false,
        'error' => (string)($check['error'] ?? 'IMEI provera trenutno nije uspela.'),
        'csrf' => csrfToken(),
    ], 422);
}

$result = $check['result'];
$extended = null;
$extendedError = '';
$billingInfo = '';

if ($selectedKeys !== []) {
    if ($userId <= 0) {
        $extendedError = 'Prijavi se za proširene IMEI provere.';
    } else {
        $ext = checkImeiExtended(
            $imei,
            $selectedKeys,
            trim((string)($result['brand'] ?? '')),
            trim((string)($result['name'] ?? ''))
        );
        if (!empty($ext['ok']) && is_array($ext['extended'] ?? null)) {
            $extended = $ext['extended'];
            $chargedCredits = (int)($ext['charged_credits'] ?? 0);
            $chargedDin = (int)($ext['charged_din'] ?? 0);
            if (empty($ext['cached'])) {
                if (!empty($ext['used_free'])) {
                    $billingInfo = 'Provera je uračunata u besplatni dnevni limit.';
                } elseif ($chargedCredits > 0) {
                    $billingInfo = 'Naplaćeno: ' . $chargedCredits . ' kredita (' . number_format($chargedDin, 0, ',', '.') . ' din).';
                }
            }
        } else {
            $extendedError = (string)($ext['error'] ?? 'Proširena provera trenutno nije uspela.');
        }
    }
}

mobileApiJson([
    'ok' => true,
    'imei' => $imei,
    'result' => [
        'brand' => (string)($result['brand'] ?? ''),
        'name' => (string)($result['name'] ?? ''),
        'model' => (string)($result['model'] ?? ''),
        'tac' => (string)($result['tac'] ?? substr($imei, 0, 8)),
    ],
    'extended' => $extended,
    'extended_error' => $extendedError !== '' ? $extendedError : null,
    'billing_info' => $billingInfo !== '' ? $billingInfo : null,
    'free_remaining' => $userId > 0 ? chargeableImeiFreeChecksRemaining($userId) : 0,
    'user_credits' => $userId > 0 && function_exists('getUserCredits') ? getUserCredits($userId) : 0,
    'csrf' => csrfToken(),
]);
