<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$token = trim((string)($_GET['token'] ?? ''));
$user = $token !== '' ? confirmEmailVerification($token) : null;

if ($user) {
    setFlash('success', 'Email je potvrđen. Hvala!');
    if (isLoggedIn()) {
        header('Location: /nalog.php?tab=podesavanja');
    } else {
        header('Location: /prijava');
    }
} else {
    setFlash('danger', 'Link za potvrdu nije važeći ili je već iskorišćen. Možeš poslati novi link u podešavanjima.');
    header('Location: ' . (isLoggedIn() ? '/nalog.php?tab=podesavanja' : '/prijava'));
}
exit;
