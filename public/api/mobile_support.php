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
    $markRead = (string)($_GET['mark_read'] ?? '1') !== '0';
    if ($markRead) {
        markSupportThreadRead($userId, 'user');
    }
    $thread = getSupportThreadForUser($userId);
    mobileApiJson([
        'ok' => true,
        'thread' => $thread,
        'csrf' => csrfToken(),
    ]);
}

if ($method !== 'POST') {
    mobileApiJson(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

if (!verifyCsrf(mobileCsrfFromRequest())) {
    mobileApiJson(['ok' => false, 'error' => 'csrf', 'csrf' => csrfToken()], 403);
}

$text = trim((string)($_POST['text'] ?? ''));
$topic = trim((string)($_POST['topic'] ?? ''));

if ($text === '') {
    mobileApiJson(['ok' => false, 'error' => 'Poruka ne može biti prazna.', 'csrf' => csrfToken()], 422);
}
if (mb_strlen($text, 'UTF-8') > 2000) {
    $text = mb_substr($text, 0, 2000, 'UTF-8');
}

$thread = appendSupportMessage($userId, 'user', $text, $topic);
mobileApiJson([
    'ok' => true,
    'thread' => $thread,
    'csrf' => csrfToken(),
]);
