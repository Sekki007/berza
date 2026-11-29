<?php

declare(strict_types=1);

/**
 * Instagram webhook (Meta). Podesi u Meta aplikaciji:
 *   Callback URL:  https://kupitelefon.rs/api/instagram-webhook.php
 *   Verify token:  iz admin → Instagram bot
 *   Polje (field): messages
 */

if (!defined('KT_SKIP_BACKGROUND')) {
    define('KT_SKIP_BACKGROUND', true);
}
require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Meta proverava adresu: vrati hub.challenge ako se verify token poklapa.
if ($method === 'GET') {
    $mode = (string)($_GET['hub_mode'] ?? '');
    $token = (string)($_GET['hub_verify_token'] ?? '');
    $challenge = (string)($_GET['hub_challenge'] ?? '');
    if ($mode === 'subscribe' && $token !== '' && hash_equals((string)igBotSettings()['verify_token'], $token)) {
        header('Content-Type: text/plain; charset=utf-8');
        echo preg_replace('/[^A-Za-z0-9_-]/', '', $challenge);
        exit;
    }
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    exit;
}

$raw = (string)file_get_contents('php://input');
if (!igBotVerifySignature($raw, (string)($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? ''))) {
    http_response_code(403);
    echo 'Bad signature';
    exit;
}

$payload = json_decode($raw, true);
$events = is_array($payload) ? igBotParseEvents($payload) : [];

// Meta očekuje brz odgovor; obrada (AI + slanje) ide posle.
http_response_code(200);
header('Content-Type: text/plain; charset=utf-8');
echo 'EVENT_RECEIVED';
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
ignore_user_abort(true);
@set_time_limit(120);

if ($events === [] || !igBotReady()) {
    exit;
}
igBotMaybeRefreshToken();
foreach ($events as $ev) {
    try {
        igBotHandleMessage($ev['sender'], $ev['text'], $ev['mid']);
    } catch (Throwable $e) {
        error_log('instagram_bot: ' . $e->getMessage());
    }
}
