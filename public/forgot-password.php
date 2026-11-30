<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

if (isLoggedIn()) {
    header('Location: /nalog.php');
    exit;
}

$error = '';
$infoNotice = '';
$phoneValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('/forgot-password.php');

    $phoneValue = trim((string)($_POST['phone'] ?? ''));
    $user = $phoneValue !== '' ? findUserByPhone($phoneValue) : null;

    if ($user && isPhoneVerified($user)) {
        $result = sendUserOtp((int)$user['id'], 'password_reset');
        if (!empty($result['ok'])) {
            $_SESSION['pending_password_reset_user_id'] = (int)$user['id'];
            unset($_SESSION['password_reset_verified']);
            setFlash('success', 'SMS kod je poslat. Unesi ga na sledećem koraku.');
            header('Location: /reset-password.php');
            exit;
        }
        $error = (string)($result['error'] ?? 'SMS nije poslat.');
    } elseif ($user && !isPhoneVerified($user)) {
        $_SESSION['pending_phone_verify_user_id'] = (int)$user['id'];
        setFlash('danger', 'Prvo potvrdi telefon, pa možeš resetovati lozinku.');
        header('Location: /verify-phone.php');
        exit;
    } else {
        $infoNotice = 'Ako postoji potvrđen nalog sa ovim brojem, SMS kod će stići uskoro. Proveri da li je broj tačno unet.';
    }
}

$pageTitle = 'Zaboravljena lozinka — KupiTelefon';
$activePage = 'nalog';
$minimalHeader = true;
$showSearch = false;

require __DIR__ . '/partials/layout-start.php';
?>

<div class="main-wrap">
    <main class="content">
        <div class="breadcrumb"><a href="/">Početna</a> › Zaboravljena lozinka</div>
        <div class="form-card auth-card">
            <h1 class="auth-title">Zaboravljena lozinka</h1>
            <p style="font-size:14px;color:var(--text-muted);margin-bottom:16px;">
                Korak 1/3 — unesi broj telefona sa naloga. Poslaćemo SMS kod.
            </p>

            <?php if ($error !== ''): ?>
                <p class="form-hint" role="alert" style="color:#b91c1c;margin-bottom:12px;font-weight:600;"><?= h($error) ?></p>
            <?php endif; ?>
            <?php if ($infoNotice !== ''): ?>
                <div class="alert alert-info" role="status" style="margin-bottom:12px;"><?= h($infoNotice) ?></div>
            <?php endif; ?>

            <form method="POST">
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="forgot-phone">Broj telefona</label>
                    <input id="forgot-phone" type="tel" inputmode="tel" name="phone" required placeholder="06x xxx xxxx" value="<?= h($phoneValue) ?>" autocomplete="tel" autofocus>
                </div>
                <button class="btn-call" type="submit">Pošalji SMS kod</button>
            </form>
            <p style="margin-top:14px;font-size:13px;color:var(--text-muted);">
                <a href="/prijava">Nazad na prijavu</a>
            </p>
        </div>
    </main>
</div>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
