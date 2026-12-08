<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $requestPath === '/register.php') {
    $query = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY) ?? '');
    $target = '/registracija' . ($query !== '' ? '?' . $query : '');
    header('Location: ' . $target, true, 301);
    exit;
}

if (isLoggedIn()) {
    header('Location: /nalog.php');
    exit;
}

$site = siteSettings();
if (empty($site['enable_registration'])) {
    setFlash('danger', 'Registracija trenutno nije omogućena.');
    header('Location: /login.php');
    exit;
}

$form = [
    'full_name' => '',
    'username' => '',
    'phone' => '',
    'email' => '',
    'account_type' => 'private',
];
$formError = '';
$acceptedTerms = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('/registracija');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $accountType = trim((string)($_POST['account_type'] ?? 'private')) === 'business' ? 'business' : 'private';
    $acceptedTerms = !empty($_POST['accept_terms']);

    $form = [
        'full_name' => $fullName,
        'username' => $username,
        'phone' => $phone,
        'email' => $email,
        'account_type' => $accountType,
    ];

    $normalized = normalizePhoneRs($phone);
    if ($fullName === '' || mb_strlen($fullName) < 2) {
        $formError = 'Unesi ime i prezime (ili naziv firme).';
    } elseif ($normalized === null || !isAllowedSmsPhone($normalized)) {
        $formError = 'Unesi validan srpski mobilni broj (npr. 06x xxx xxxx).';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Email adresa nije ispravnog formata (ili ostavi polje prazno).';
    } elseif (strlen($password) < 6) {
        $formError = 'Lozinka mora imati najmanje 6 karaktera.';
    } elseif (mb_strlen($username) < 3) {
        $formError = 'Korisničko ime mora imati najmanje 3 karaktera.';
    } elseif (!$acceptedTerms) {
        $formError = 'Potvrdi da prihvataš Uslove korišćenja i Politiku privatnosti.';
    } elseif (findUserByUsername($username)) {
        $formError = 'Korisničko ime je zauzeto. Izaberi drugo.';
    } elseif (findUserByPhone($normalized)) {
        $formError = 'Ovaj broj telefona je već registrovan.';
    } else {
        $userId = registerUser($username, $password, $fullName, $phone);
        if ($userId === false) {
            $formError = 'Registracija nije uspela. Proveri podatke i pokušaj ponovo.';
        } else {
            $extraPatch = [];
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $extraPatch['email'] = $email;
            }
            if ($accountType === 'business') {
                $extraPatch['account_type'] = 'business';
                $extraPatch['shop_name'] = $fullName;
            }
            if ($extraPatch !== []) {
                patchUser($userId, $extraPatch);
            }
            $_SESSION['pending_phone_verify_user_id'] = $userId;

            if (!smsEnabled()) {
                patchUser($userId, ['phone_verified_at' => date('Y-m-d H:i:s')]);
                unset($_SESSION['pending_phone_verify_user_id']);
                queueFacebookPixelEvent('CompleteRegistration', ['status' => 'auto']);
                queueGoogleTagEvent('sign_up', ['method' => 'phone_auto']);
                $createdUser = findUserById($userId);
                if ($createdUser) {
                    session_regenerate_id(true);
                    setSessionUserFromProfile($createdUser);
                    setFlash('success', 'Nalog je kreiran i automatski si prijavljen.' . ($accountType === 'business' ? ' Dodaj PIB u Profilu da dobiješ bedž firme.' : ''));
                    header('Location: /nalog.php' . ($accountType === 'business' ? '?tab=profil' : ''));
                    exit;
                }
                setFlash('success', 'Nalog je kreiran. Sada se možeš prijaviti.');
                header('Location: /prijava');
                exit;
            }

            $otp = sendUserOtp($userId, 'phone_verify');
            if (!empty($otp['ok'])) {
                setFlash('success', 'Nalog je kreiran. Unesi SMS kod koji smo poslali.');
            } else {
                $fallbackSent = false;
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && function_exists('mailIsConfigured') && mailIsConfigured()) {
                    $emailOtp = sendUserOtp($userId, 'phone_verify', null, 'email', $email);
                    $fallbackSent = !empty($emailOtp['ok']);
                }
                if ($fallbackSent) {
                    setFlash('success', 'Nalog je kreiran. SMS trenutno ne radi, pa smo poslali OTP kod na email.');
                } else {
                    setFlash('danger', 'Nalog je kreiran, ali SMS nije poslat: ' . (string)($otp['error'] ?? 'greška') . '. Na sledećem koraku možeš izmeniti broj ili poslati kod ponovo.');
                }
            }
            header('Location: /verify-phone.php');
            exit;
        }
    }
}

$pageTitle = 'Registracija — KupiTelefon';
$canonicalUrl = absoluteUrl('/registracija');
$robotsMeta = 'noindex,follow';
$activePage = 'nalog';
$minimalHeader = true;
$showSearch = false;

require __DIR__ . '/partials/layout-start.php';
?>

<div class="main-wrap">
    <main class="content">
        <div class="breadcrumb"><a href="/">Početna</a> › Registracija</div>
        <div class="form-card auth-card">
            <h1 class="auth-title">Registracija</h1>
            <p style="font-size:14px;color:var(--text-muted);margin-bottom:16px;">
                <?= smsEnabled() ? 'Poslaćemo SMS kod na tvoj mobilni broj radi potvrde.' : 'Napravi besplatan nalog za postavljanje oglasa i dopisivanje.' ?>
            </p>

            <?php if ($formError !== ''): ?>
                <p class="form-hint" role="alert" style="color:#b91c1c;margin-bottom:12px;font-weight:600;"><?= h($formError) ?></p>
            <?php endif; ?>

            <form method="POST" id="register-form" data-register-form>
                <?= csrfField() ?>
                <div class="form-group">
                    <span class="filter-label" style="display:block;margin-bottom:6px;">Tip naloga</span>
                    <div class="filter-chips" role="radiogroup" aria-label="Tip naloga">
                        <label class="filter-chip<?= $form['account_type'] === 'private' ? ' is-active' : '' ?>">
                            <input type="radio" name="account_type" value="private" <?= $form['account_type'] === 'private' ? 'checked' : '' ?>>
                            <span>Fizičko lice</span>
                        </label>
                        <label class="filter-chip<?= $form['account_type'] === 'business' ? ' is-active' : '' ?>">
                            <input type="radio" name="account_type" value="business" <?= $form['account_type'] === 'business' ? 'checked' : '' ?>>
                            <span>Firma / Servis / Radnja</span>
                        </label>
                    </div>
                    <p class="form-hint" style="margin-top:6px;">Firme i servisi nakon registracije dodaju PIB u profilu za verifikovan bedž i objavu servisnih usluga.</p>
                </div>
                <div class="form-group">
                    <label for="register-full-name">Ime i prezime (ili naziv firme)</label>
                    <input id="register-full-name" type="text" name="full_name" required autocomplete="name" value="<?= h($form['full_name']) ?>">
                </div>
                <div class="form-group">
                    <label for="register-username">Korisničko ime</label>
                    <input type="text" name="username" id="register-username" required minlength="3" maxlength="40" autocomplete="username" value="<?= h($form['username']) ?>" data-username-check>
                    <p class="form-hint" id="username-status" style="margin-top:6px;" aria-live="polite"></p>
                </div>
                <div class="form-group">
                    <label for="register-phone">Mobilni telefon</label>
                    <input id="register-phone" type="tel" inputmode="tel" name="phone" required placeholder="06x xxx xxxx" autocomplete="tel" value="<?= h($form['phone']) ?>">
                    <p class="form-hint" style="margin-top:6px;">Samo srpski mobilni brojevi (+3816…).</p>
                </div>
                <div class="form-group">
                    <label for="register-email">Email <span style="font-weight:400;color:var(--text-muted);">(opciono — za obaveštenja i oporavak naloga)</span></label>
                    <input id="register-email" type="email" name="email" value="<?= h($form['email']) ?>" placeholder="tvoj@email.com" autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="register-password">Lozinka</label>
                    <div class="password-field">
                        <input id="register-password" type="password" name="password" required minlength="6" autocomplete="new-password">
                        <button type="button" class="password-toggle-btn" data-toggle-password="register-password" aria-label="Prikaži lozinku" aria-pressed="false">Prikaži</button>
                    </div>
                    <p class="form-hint" style="margin-top:4px;">Najmanje 6 karaktera.</p>
                </div>
                <div class="form-group register-terms">
                    <label class="register-terms-label">
                        <input type="checkbox" name="accept_terms" value="1" <?= $acceptedTerms ? 'checked' : '' ?> required>
                        <span>
                            Prihvatam
                            <a href="/uslovi" target="_blank" rel="noopener">Uslove korišćenja</a>
                            i
                            <a href="/privatnost" target="_blank" rel="noopener">Politiku privatnosti</a>.
                        </span>
                    </label>
                </div>
                <button class="btn-call" type="submit" id="register-submit">Kreiraj nalog</button>
            </form>
            <p style="margin-top:14px;font-size:13px;color:var(--text-muted);">
                Već imaš nalog? <a href="/prijava">Prijavi se</a>
            </p>
        </div>
    </main>
</div>

<script>
(function () {
  var input = document.getElementById('register-username');
  var statusEl = document.getElementById('username-status');
  var form = document.getElementById('register-form');
  var submitBtn = document.getElementById('register-submit');
  if (!input || !statusEl || !form) return;

  var timer = null;
  var lastChecked = '';
  var available = null;

  function setStatus(text, color, isAvailable) {
    statusEl.textContent = text || '';
    statusEl.style.color = color || 'var(--text-muted)';
    available = isAvailable;
    if (submitBtn) {
      submitBtn.disabled = isAvailable === false;
    }
  }

  function checkUsername() {
    var value = (input.value || '').trim();
    if (value === lastChecked && available !== null) return;
    lastChecked = value;

    if (value.length === 0) {
      setStatus('', '', null);
      return;
    }
    if (value.length < 3) {
      setStatus('Korisničko ime mora imati najmanje 3 karaktera.', '#b45309', false);
      return;
    }

    setStatus('Proveravam…', 'var(--text-muted)', null);

    fetch('/api/check-username.php?username=' + encodeURIComponent(value), {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if ((input.value || '').trim() !== value) return;
        if (data.available === true) {
          setStatus(data.message || 'Dostupno.', 'var(--kp-green-dark, #15803d)', true);
        } else if (data.available === false) {
          setStatus(data.message || 'Zauzeto.', '#b91c1c', false);
        } else {
          setStatus('', '', null);
        }
      })
      .catch(function () {
        setStatus('Provera trenutno nije dostupna.', '#b45309', null);
      });
  }

  input.addEventListener('input', function () {
    available = null;
    if (submitBtn) submitBtn.disabled = false;
    clearTimeout(timer);
    timer = setTimeout(checkUsername, 350);
  });

  input.addEventListener('blur', checkUsername);

  form.addEventListener('submit', function (e) {
    var value = (input.value || '').trim();
    if (value.length < 3) {
      e.preventDefault();
      setStatus('Korisničko ime mora imati najmanje 3 karaktera.', '#b91c1c', false);
      input.focus();
      return;
    }
    if (available === false) {
      e.preventDefault();
      setStatus('Izaberi drugo korisničko ime — ovo je zauzeto.', '#b91c1c', false);
      input.focus();
    }
  });

  if ((input.value || '').trim().length >= 3) {
    checkUsername();
  }
})();
</script>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
