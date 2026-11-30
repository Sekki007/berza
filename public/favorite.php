<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$adId = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$wantsJson = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
    || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';

if ($adId <= 0) {
    if ($wantsJson) {
        http_response_code(400);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'invalid_id']);
        exit;
    }
    header('Location: /');
    exit;
}

$added = toggleFavorite($adId);
if ($wantsJson) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'ok' => true,
        'ad_id' => $adId,
        'favorite' => $added,
        'message' => $added ? 'Oglas je dodat u omiljene.' : 'Oglas je uklonjen iz omiljenih.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

setFlash('success', $added ? 'Oglas je dodat u omiljene.' : 'Oglas je uklonjen iz omiljenih.');

$redirect = $_SERVER['HTTP_REFERER'] ?? '/favorites.php';
header('Location: ' . $redirect);
exit;
