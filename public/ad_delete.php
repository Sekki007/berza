<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
requireLogin();

$return = trim((string)($_POST['return'] ?? $_GET['return'] ?? ''));
$defaultReturn = isAdmin() ? '/ads.php' : '/nalog.php?tab=oglasi';
if ($return === '' || !(str_starts_with($return, '/ads.php') || str_starts_with($return, '/nalog.php'))) {
    $return = $defaultReturn;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    setFlash('danger', 'Brisanje oglasa zahteva potvrdu.');
    header('Location: ' . $return);
    exit;
}
requireCsrf($return);

$adId = (int)($_POST['id'] ?? 0);

if ($adId <= 0) {
    setFlash('danger', 'Neispravan ID oglasa.');
    header('Location: ' . $return);
    exit;
}

$ad = getAdById($adId);
$userId = (int)currentUser()['id'];
$allowed = $ad && (isAdmin() || userOwnsAd($ad, $userId));

if (!$allowed) {
    setFlash('danger', 'Oglas nije pronađen ili nemaš dozvolu.');
    header('Location: ' . $return);
    exit;
}

if (deleteAdById($adId)) {
    setFlash('success', 'Oglas je obrisan.');
} else {
    setFlash('danger', 'Oglas nije pronađen.');
}

header('Location: ' . $return);
exit;
