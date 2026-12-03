<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = (string)file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) {
    $body = $_POST;
}

$clientId = preg_replace('/[^A-Za-z0-9._-]/', '', trim((string)($body['client_id'] ?? ''))) ?? '';
if ($clientId === '' || strlen($clientId) < 6) {
    $clientId = substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 24);
}
$clientId = substr($clientId, 0, 64);

$screen = preg_replace('/[^A-Za-z0-9_\/-]/', '', trim((string)($body['screen'] ?? 'feed'))) ?? 'feed';
if ($screen === '') {
    $screen = 'feed';
}
$screen = substr($screen, 0, 64);

$screenTitle = trim((string)($body['screen_title'] ?? $screen));
if (mb_strlen($screenTitle) > 80) {
    $screenTitle = mb_substr($screenTitle, 0, 80);
}

$event = trim((string)($body['event'] ?? 'screen_view'));
if (!in_array($event, ['screen_view', 'heartbeat', 'app_open'], true)) {
    $event = 'screen_view';
}

$appVersion = preg_replace('/[^A-Za-z0-9._-]/', '', trim((string)($body['app_version'] ?? ''))) ?? '';
$appVersion = substr($appVersion, 0, 24);

$user = currentUser();
$userId = $user ? (int)($user['id'] ?? 0) : 0;
$now = time();

// 1. Snimi u lokalni Realtime fajl za trenutni prikaz u /admin_analytics.php
$rtFile = dataPath('mobile_realtime.json');
$fp = @fopen($rtFile, 'c+');
if ($fp !== false) {
    if (@flock($fp, LOCK_EX)) {
        $rawStore = stream_get_contents($fp);
        $store = is_string($rawStore) && $rawStore !== '' ? json_decode($rawStore, true) : [];
        if (!is_array($store)) {
            $store = [];
        }
        $clients = is_array($store['clients'] ?? null) ? $store['clients'] : [];

        // Očisti neaktivne duže od 30 minuta
        $cutoff = $now - 1800;
        foreach ($clients as $cid => $info) {
            if (!is_array($info) || (int)($info['last_seen'] ?? 0) < $cutoff) {
                unset($clients[$cid]);
            }
        }
        // Bezbednosni limit broja unosa
        if (count($clients) > 5000) {
            uasort($clients, static fn($a, $b) => (int)($b['last_seen'] ?? 0) <=> (int)($a['last_seen'] ?? 0));
            $clients = array_slice($clients, 0, 3000, true);
        }

        $prev = is_array($clients[$clientId] ?? null) ? $clients[$clientId] : [];
        $clients[$clientId] = [
            'first_seen' => (int)($prev['first_seen'] ?? $now),
            'last_seen' => $now,
            'screen' => $screen,
            'screen_title' => $screenTitle,
            'app_version' => $appVersion !== '' ? $appVersion : (string)($prev['app_version'] ?? ''),
            'user_id' => $userId > 0 ? $userId : (int)($prev['user_id'] ?? 0),
        ];

        $newJson = json_encode(['updated_at' => $now, 'clients' => $clients], JSON_UNESCAPED_UNICODE);
        if (is_string($newJson)) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, $newJson);
            fflush($fp);
        }
        @flock($fp, LOCK_UN);
    }
    fclose($fp);
}

// 2. Prosledi u Google Analytics 4 (Measurement Protocol) ako su uneti Measurement ID i API Secret
$ga4Sent = false;
$ga4Id = function_exists('googleTagGa4Id') ? googleTagGa4Id() : '';
$ga4Enabled = function_exists('googleTagEnabled') && googleTagEnabled();
$apiSecret = trim((string)(siteSettings()['ga4_api_secret'] ?? envValue('GA4_API_SECRET', '')));

if ($ga4Enabled && $ga4Id !== '' && $apiSecret !== '' && function_exists('curl_init')) {
    $mpUrl = 'https://www.google-analytics.com/mp/collect?measurement_id=' . rawurlencode($ga4Id)
        . '&api_secret=' . rawurlencode($apiSecret);

    $mpPayload = [
        'client_id' => $clientId,
        'events' => [
            [
                'name' => $event === 'heartbeat' ? 'user_engagement' : 'page_view',
                'params' => [
                    'page_location' => 'https://kupitelefon.rs/app/' . ltrim($screen, '/'),
                    'page_title' => $screenTitle . ' (Android)',
                    'screen_name' => $screen,
                    'app_version' => $appVersion,
                    'platform' => 'android',
                    'engagement_time_msec' => $event === 'heartbeat' ? 60000 : 1200,
                ],
            ],
        ],
    ];
    if ($userId > 0) {
        $mpPayload['user_id'] = (string)$userId;
    }

    $ch = curl_init($mpUrl);
    if ($ch !== false) {
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($mpPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 2,
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $ga4Sent = ($code >= 200 && $code < 300);
    }
}

echo json_encode([
    'ok' => true,
    'ga4_forwarded' => $ga4Sent,
]);
