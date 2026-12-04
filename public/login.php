<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $requestPath === '/login.php') {
    $query = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY) ?? '');
    $target = '/prijava' . ($query !== '' ? '?' . $query : '');
    header('Location: ' . $target, true, 301);
    exit;
}

if (isLoggedIn()) {
    $next = safeAppRedirectPath($_GET['next'] ?? '', isAdmin() ? '/dashboard.php' : '/nalog.php');
    header('Location: ' . $next);
    exit;
}

$loginNext = safeAppRedirectPath($_GET['next'] ?? $_POST['next'] ?? '', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('/prijava');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $rememberMe = !empty($_POST['remember_me']);
    $_SESSION['login_last_username'] = $username;
    $user = findUserByUsername($username);
    if (!$user && $username !== '' && str_contains($username, '@')) {
        foreach (getUsers() as $cand) {
            if (strcasecmp(trim((string)($cand['email'] ?? '')), $username) === 0) {
                $user = $cand;
                break;
            }
        }
    }
    if (!$user && $username !== '' && function_exists('findUserByPhone')) {
        $user = findUserByPhone($username);
    }
    $failUrl = '/prijava' . ($loginNext !== '' ? ('?next=' . rawurlencode($loginNext)) : '');

    if ($user && password_verify($password, $user['password_hash'])) {
        unset($_SESSION['login_last_username']);
        if (!empty($user['is_blocked'])) {
            setFlash('danger', 'Ovaj nalog je blokiran' . (!empty($user['blocked_reason']) ? ': ' . $user['blocked_reason'] : '.'));
            header('Location: ' . $failUrl);
            exit;
        }

        $isAdminUser = !empty($user['is_admin']) || $user['username'] === 'admin';
        if (!$isAdminUser && !isPhoneVerified($user)) {
            $_SESSION['pending_phone_verify_user_id'] = (int)$user['id'];
            if ($loginNext !== '') {
                $_SESSION['after_verify_next'] = $loginNext;
            }
            setFlash('danger', 'Prvo potvrdi broj telefona SMS kodom.');
            header('Location: /verify-phone.php');
            exit;
        }

        session_regenerate_id(true);
        setSessionUserFromProfile($user);
        issueRememberLogin($user, $rememberMe);
        setFlash('success', 'Uspešno ste prijavljeni.');
        $okFallback = $isAdminUser ? '/dashboard.php' : '/nalog.php';
        header('Location: ' . ($loginNext !== '' ? $loginNext : $okFallback));
        exit;
    }

    setFlash('danger', 'Pogrešno korisničko ime, telefon ili lozinka.');
    header('Location: ' . $failUrl);
    exit;
}

$lastUsername = (string)($_SESSION['login_last_username'] ?? '');
unset($_SESSION['login_last_username']);

$pageTitle = 'Prijava — KupiTelefon';
$canonicalUrl = absoluteUrl('/prijava');
$robotsMeta = 'noindex,follow';
$activePage = 'nalog';
$minimalHeader = true;
$showSearch = false;

require __DIR__ . '/partials/layout-start.php';
?>

<div class="main-wrap">
    <main class="content">
        <div class="breadcrumb"><a href="/">Početna</a> › Prijava</div>
        <div class="form-card auth-card">
            <h1 class="auth-title">Prijava</h1>
            <form method="POST">
                <?= csrfField() ?>
                <?php if ($loginNext !== ''): ?>
                    <input type="hidden" name="next" value="<?= h($loginNext) ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label for="login-username">Korisničko ime, telefon ili email</label>
                    <input id="login-username" type="text" name="username" value="<?= h($lastUsername) ?>" required autocomplete="username" autofocus>
                </div>
                <div class="form-group">
                    <label for="login-password">Lozinka</label>
                    <div class="password-field">
                        <input id="login-password" type="password" name="password" required autocomplete="current-password">
                        <button type="button" class="password-toggle-btn" data-toggle-password="login-password" aria-label="Prikaži lozinku" aria-pressed="false">Prikaži</button>
                    </div>
                </div>
                <div class="form-group" style="margin-top:-6px;">
                    <label class="check-inline" style="font-size:13px;">
                        <input type="checkbox" name="remember_me" value="1" checked>
                        <span>Zapamti me na ovom uređaju</span>
                    </label>
                </div>
                <button class="btn-call" type="submit">Prijavi se</button>
            </form>
            <p style="margin-top:14px;font-size:13px;color:var(--text-muted);">
                Nemaš nalog? <a href="/registracija">Registruj se</a>
            </p>
            <p style="margin-top:8px;font-size:13px;color:var(--text-muted);">
                <a href="/forgot-password.php">Zaboravljena lozinka?</a>
            </p>
        </div>
    </main>
</div>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
