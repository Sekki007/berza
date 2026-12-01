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

function mobileFormatSavedSearch(array $row): array
{
    $filters = is_array($row['filters'] ?? null) ? $row['filters'] : [];
    $parts = [];
    if (!empty($filters['q'])) $parts[] = '„' . $filters['q'] . '“';
    if (!empty($filters['brand'])) $parts[] = (string)$filters['brand'];
    if (!empty($filters['location'])) $parts[] = (string)$filters['location'];
    if (!empty($filters['condition'])) $parts[] = (string)$filters['condition'];
    if (!empty($filters['min_price']) || !empty($filters['max_price'])) {
        $min = (string)($filters['min_price'] ?? '');
        $max = (string)($filters['max_price'] ?? '');
        $parts[] = ($min !== '' ? $min : '0') . '–' . ($max !== '' ? $max : '∞') . ' €';
    }
    if (!empty($filters['min_battery'])) $parts[] = 'BH ' . $filters['min_battery'] . '%+';
    $summary = $parts !== [] ? implode(' · ', $parts) : 'Svi oglasi';
    $name = trim((string)($row['name'] ?? ''));
    if ($name === '') {
        $name = $summary;
    }

    $matchCount = function_exists('savedSearchMatchedIds') ? count(savedSearchMatchedIds($row)) : count((array)($row['last_match_ids'] ?? []));

    return [
        'id' => (int)($row['id'] ?? 0),
        'name' => $name,
        'summary' => $summary,
        'alert_enabled' => !empty($row['alert_enabled']),
        'match_count' => $matchCount,
        'q' => (string)($filters['q'] ?? ''),
        'type' => (string)($filters['type'] ?? ''),
        'brand' => (string)($filters['brand'] ?? ''),
        'location' => (string)($filters['location'] ?? ''),
        'condition' => (string)($filters['condition'] ?? ''),
        'min_price' => (string)($filters['min_price'] ?? ''),
        'max_price' => (string)($filters['max_price'] ?? ''),
        'min_battery' => (string)($filters['min_battery'] ?? ''),
        'created_at' => (string)($row['created_at'] ?? ''),
        'relative' => function_exists('formatRelativeTime') ? formatRelativeTime((string)($row['created_at'] ?? '')) : '',
    ];
}

if ($method === 'GET') {
    $rows = function_exists('getSavedSearchesForUser') ? getSavedSearchesForUser($userId) : [];
    usort($rows, static fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
    mobileApiJson([
        'ok' => true,
        'items' => array_map('mobileFormatSavedSearch', $rows),
        'csrf' => csrfToken(),
    ]);
}

if ($method !== 'POST') {
    mobileApiJson(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

if (!verifyCsrf(mobileCsrfFromRequest())) {
    mobileApiJson(['ok' => false, 'error' => 'csrf', 'csrf' => csrfToken()], 403);
}

$action = trim((string)($_POST['action'] ?? 'create'));

if ($action === 'create') {
    if (!function_exists('createSavedSearch')) {
        mobileApiJson(['ok' => false, 'error' => 'unavailable', 'csrf' => csrfToken()], 500);
    }
    $filters = [
        'q' => trim((string)($_POST['q'] ?? '')),
        'type' => trim((string)($_POST['type'] ?? '')),
        'listing_type' => trim((string)($_POST['listing_type'] ?? '')),
        'brand' => trim((string)($_POST['brand'] ?? '')),
        'location' => trim((string)($_POST['location'] ?? '')),
        'condition' => trim((string)($_POST['condition'] ?? '')),
        'min_price' => trim((string)($_POST['min_price'] ?? '')),
        'max_price' => trim((string)($_POST['max_price'] ?? '')),
        'min_battery' => trim((string)($_POST['min_battery'] ?? '')),
    ];
    $name = trim((string)($_POST['name'] ?? ''));
    $created = createSavedSearch($userId, $filters, $name, true);
    if (!$created) {
        mobileApiJson([
            'ok' => false,
            'error' => 'save_failed',
            'message' => 'Izaberi bar jedan filter ili oslobodi mesto (maks. 20 sačuvanih pretraga).',
            'csrf' => csrfToken(),
        ], 422);
    }
    mobileApiJson([
        'ok' => true,
        'item' => mobileFormatSavedSearch($created),
        'message' => 'Pretraga je sačuvana! Dobićeš obaveštenje za nove oglase.',
        'csrf' => csrfToken(),
    ]);
}

if ($action === 'toggle_alert') {
    $id = (int)($_POST['id'] ?? 0);
    $enabled = !in_array(strtolower(trim((string)($_POST['alert_enabled'] ?? '1'))), ['0', 'false', ''], true);
    $ok = ($id > 0 && function_exists('updateSavedSearch')) ? updateSavedSearch($id, $userId, ['alert_enabled' => $enabled]) : false;
    mobileApiJson([
        'ok' => $ok,
        'alert_enabled' => $enabled,
        'csrf' => csrfToken(),
    ], $ok ? 200 : 404);
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $ok = ($id > 0 && function_exists('deleteSavedSearch')) ? deleteSavedSearch($id, $userId) : false;
    mobileApiJson([
        'ok' => $ok,
        'deleted' => $ok,
        'csrf' => csrfToken(),
    ], $ok ? 200 : 404);
}

mobileApiJson(['ok' => false, 'error' => 'unknown_action', 'csrf' => csrfToken()], 400);
