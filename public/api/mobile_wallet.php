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

function mobileWalletPayload(int $userId): array
{
    $enabled = function_exists('creditsEnabled') && creditsEnabled();
    $balance = function_exists('getUserCredits') ? getUserCredits($userId) : 0;
    $label = function_exists('creditCurrencyLabel') ? creditCurrencyLabel() : 'din';
    $amounts = function_exists('creditTopupAmounts') ? creditTopupAmounts() : [500, 1000, 2000, 5000];
    $paymentInfo = function_exists('creditPaymentInfo') ? creditPaymentInfo() : '';
    $txRaw = function_exists('getCreditTransactionsForUser') ? getCreditTransactionsForUser($userId, 25) : [];
    $depRaw = function_exists('getCreditDepositsForUser') ? getCreditDepositsForUser($userId) : [];

    $transactions = [];
    foreach ($txRaw as $t) {
        $transactions[] = [
            'id' => (int)($t['id'] ?? 0),
            'amount' => (int)($t['amount'] ?? 0),
            'balance_after' => (int)($t['balance_after'] ?? 0),
            'type' => (string)($t['type'] ?? ''),
            'note' => (string)($t['note'] ?? ''),
            'created_at' => (string)($t['created_at'] ?? ''),
        ];
    }

    $deposits = [];
    foreach ($depRaw as $d) {
        $deposits[] = [
            'id' => (int)($d['id'] ?? 0),
            'amount' => (int)($d['amount'] ?? 0),
            'status' => (string)($d['status'] ?? 'pending'),
            'reference' => (string)($d['reference'] ?? ''),
            'created_at' => (string)($d['created_at'] ?? ''),
        ];
    }

    return [
        'credits_enabled' => $enabled,
        'balance' => $balance,
        'currency_label' => $label,
        'topup_amounts' => array_values(array_map('intval', $amounts)),
        'payment_info' => $paymentInfo,
        'transactions' => $transactions,
        'deposits' => $deposits,
    ];
}

if ($method === 'GET') {
    mobileApiJson(array_merge(
        ['ok' => true, 'csrf' => csrfToken()],
        mobileWalletPayload($userId)
    ));
}

if ($method !== 'POST') {
    mobileApiJson(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

if (!verifyCsrf(mobileCsrfFromRequest())) {
    mobileApiJson(['ok' => false, 'error' => 'csrf', 'csrf' => csrfToken()], 403);
}

$action = trim((string)($_POST['action'] ?? 'request_deposit'));
if ($action === 'request_deposit') {
    if (!function_exists('creditsEnabled') || !creditsEnabled()) {
        mobileApiJson(['ok' => false, 'error' => 'Krediti trenutno nisu uključeni.', 'csrf' => csrfToken()], 422);
    }
    $amount = (int)($_POST['amount'] ?? 0);
    $dep = requestCreditDeposit($userId, $amount);
    if (!$dep) {
        mobileApiJson(['ok' => false, 'error' => 'Neispravan iznos za dopunu kredita.', 'csrf' => csrfToken()], 422);
    }
    mobileApiJson(array_merge(
        [
            'ok' => true,
            'message' => 'Zahtev za dopunu (' . $amount . ' ' . creditCurrencyLabel() . ') je evidentiran.',
            'csrf' => csrfToken(),
        ],
        mobileWalletPayload($userId)
    ));
}

mobileApiJson(['ok' => false, 'error' => 'unknown_action', 'csrf' => csrfToken()], 400);
