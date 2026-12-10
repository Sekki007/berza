<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$id = (int)($_GET['id'] ?? 0);
$ad = $id > 0 ? getAdById($id) : null;
if (!$ad) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Oglas nije pronađen.';
    exit;
}

$isActive = (int)($ad['is_active'] ?? 0) === 1;
$isOwnerOrAdmin = isLoggedIn() && (isAdmin() || (int)(currentUser()['id'] ?? 0) === (int)($ad['created_by'] ?? 0));
if (!$isActive && !$isOwnerOrAdmin) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Oglas nije dostupan.';
    exit;
}

$force = isset($_GET['refresh']) && $_GET['refresh'] === '1' && $isOwnerOrAdmin;
$pathRel = ensureAdStoryCard($ad, $force);
$fs = adStoryCardFilesystemPath($id);
if ($pathRel === '' || !is_file($fs)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Story slika nije dostupna.';
    exit;
}

$download = isset($_GET['download']) && $_GET['download'] !== '0';
$filename = 'kupitelefon-story-' . $id . '.jpg';

header('Content-Type: image/jpeg');
header('Content-Length: ' . (string)filesize($fs));
header('Cache-Control: public, max-age=300');
header(($download ? 'Content-Disposition: attachment; filename="' : 'Content-Disposition: inline; filename="') . $filename . '"');
readfile($fs);
exit;
