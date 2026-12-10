<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
requireLogin();

$user = currentUser();
$userId = (int)$user['id'];
$profile = findUserById($userId) ?? $user;
$site = siteSettings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('/nalog.php');
    $action = trim((string)($_POST['action'] ?? 'profile'));

    if ($action === 'change_password') {
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['new_password_confirm'] ?? '');
        $freshUser = findUserById($userId);
        if (!$freshUser || !password_verify($currentPass, (string)($freshUser['password_hash'] ?? ''))) {
            setFlash('danger', 'Trenutna lozinka nije tačna.');
        } elseif (strlen($newPass) < 6) {
            setFlash('danger', 'Nova lozinka mora imati najmanje 6 karaktera.');
        } elseif ($newPass !== $confirmPass) {
            setFlash('danger', 'Nova lozinka i potvrda se ne poklapaju.');
        } elseif (updateUserPassword($userId, $newPass)) {
            setFlash('success', 'Lozinka je uspešno promenjena.');
        } else {
            setFlash('danger', 'Promena lozinke nije uspela.');
        }
        header('Location: /nalog.php?tab=podesavanja');
        exit;
    }

    if ($action === 'renew') {
        $adId = (int)($_POST['ad_id'] ?? 0);
        if (!adExpiryEnabled()) {
            setFlash('danger', 'Rok trajanja oglasa nije uključen.');
        } elseif ($adId > 0 && renewAd($adId, $userId)) {
            setFlash('success', 'Oglas je produžen za ' . adMaxActiveDays() . ' dana.');
        } else {
            setFlash('danger', 'Oglas nije moguće produžiti.');
        }
        header('Location: /nalog.php?tab=oglasi');
        exit;
    }

    if ($action === 'obnova') {
        $adId = (int)($_POST['ad_id'] ?? 0);
        $result = $adId > 0 ? renewAdPaid($adId, $userId) : null;
        if (!$result) {
            setFlash('danger', 'Obnova nije uspela.');
        } elseif (empty($result['ok']) && ($result['error'] ?? '') === 'credits') {
            setFlash('danger', 'Nemaš dovoljno kredita za obnovu (' . formatCredits(adRenewalCredits()) . ').');
            header('Location: /nalog.php?tab=krediti');
            exit;
        } elseif (!empty($result['ok'])) {
            $cost = (int)($result['cost'] ?? 0);
            setFlash('success', 'Oglas je obnovljen' . ($cost > 0 ? ' (−' . formatCredits($cost) . ')' : '') . '. Ponovo je pri vrhu liste.');
        } else {
            setFlash('danger', 'Obnova nije uspela.');
        }
        header('Location: /nalog.php?tab=oglasi');
        exit;
    }

    if ($action === 'highlight') {
        $adId = (int)($_POST['ad_id'] ?? 0);
        $result = $adId > 0 ? activateAdHighlight($adId, $userId, 7) : null;
        if (!$result) {
            setFlash('danger', 'Isticanje nije aktivirano.');
        } elseif (empty($result['ok']) && ($result['error'] ?? '') === 'credits') {
            setFlash('danger', 'Nemaš dovoljno kredita (' . formatCredits(highlightCredits()) . ').');
            header('Location: /nalog.php?tab=krediti');
            exit;
        } elseif (!empty($result['ok'])) {
            setFlash('success', 'Oglas je istaknut plavom bojom (−' . formatCredits((int)$result['cost']) . ').');
        } else {
            setFlash('danger', 'Isticanje nije aktivirano.');
        }
        header('Location: /nalog.php?tab=oglasi');
        exit;
    }

    if ($action === 'sold') {
        $adId = (int)($_POST['ad_id'] ?? 0);
        $result = $adId > 0 ? toggleAdSold($adId, $userId) : null;
        if ($result === null) {
            setFlash('danger', 'Oglas nije moguće ažurirati.');
        } else {
            setFlash('success', $result ? 'Oglas je označen kao prodato.' : 'Oglas je vraćen u prodaju.');
        }
        header('Location: /nalog.php?tab=oglasi');
        exit;
    }

    if ($action === 'quick_price') {
        $adId = (int)($_POST['ad_id'] ?? 0);
        $ad = $adId > 0 ? getAdById($adId) : null;
        if (!$ad || !userOwnsAd($ad, $userId)) {
            setFlash('danger', 'Oglas nije pronađen ili nemaš dozvolu.');
        } else {
            $rawPrice = trim((string)($_POST['price'] ?? ''));
            $currency = normalizeAdCurrency((string)($_POST['currency'] ?? ($ad['currency'] ?? 'eur')));
            $priceNum = (float)str_replace(['.', ',', ' '], ['', '.', ''], $rawPrice);
            if ($rawPrice === '' || $priceNum <= 0) {
                $ad['price'] = 0;
                $ad['price_type'] = 'negotiable';
                $ad['currency'] = $currency;
                saveAd($ad, $adId);
                setFlash('success', 'Cena oglasa je postavljena na „Po dogovoru“.');
            } else {
                $err = validateAdPrice($priceNum, $currency, getAdType($ad), true);
                if ($err !== null) {
                    setFlash('danger', $err);
                } else {
                    $ad['price'] = $priceNum;
                    $ad['price_type'] = 'fixed';
                    $ad['currency'] = $currency;
                    saveAd($ad, $adId);
                    setFlash('success', 'Cena je ažurirana na ' . formatAdPrice($ad) . '.');
                }
            }
        }
        header('Location: /nalog.php?tab=oglasi');
        exit;
    }

    if ($action === 'delete_ad') {
        $adId = (int)($_POST['ad_id'] ?? 0);
        $ad = $adId > 0 ? getAdById($adId) : null;
        if (!$ad || !userOwnsAd($ad, $userId)) {
            setFlash('danger', 'Oglas nije pronađen ili nemaš dozvolu.');
        } elseif (deleteAdById($adId)) {
            setFlash('success', 'Oglas je obrisan.');
        } else {
            setFlash('danger', 'Brisanje nije uspelo.');
        }
        header('Location: /nalog.php?tab=oglasi');
        exit;
    }

    if ($action === 'buy_top') {
        $adId = (int)($_POST['ad_id'] ?? 0);
        $packageId = trim((string)($_POST['package_id'] ?? ''));
        $pkg = findTopPackage($packageId);
        if (creditsEnabled() && $pkg && getUserCredits($userId) < (int)round((float)$pkg['price'])) {
            setFlash('danger', 'Nemaš dovoljno kredita. Dopuni saldo pa pokušaj ponovo.');
            header('Location: /nalog.php?tab=krediti');
            exit;
        }
        $order = createTopOrder($userId, $adId, $packageId);
        if (!$order) {
            setFlash('danger', 'TOP paket nije moguće naručiti.');
        } elseif (($order['status'] ?? '') === 'paid') {
            $msg = 'TOP isticanje je aktivirano na ' . (int)$order['days'] . ' dana.';
            if (($order['paid_with'] ?? '') === 'credits') {
                $msg .= ' Skinuto ' . formatCredits((int)$order['price']) . '.';
            }
            setFlash('success', $msg);
        } else {
            setFlash('success', 'Porudžbina TOP paketa je poslata. Čeka potvrdu uplate.');
        }
        header('Location: /nalog.php?tab=oglasi');
        exit;
    }

    if ($action === 'request_credits') {
        $amount = (int)($_POST['amount'] ?? 0);
        $deposit = requestCreditDeposit($userId, $amount);
        if (!$deposit) {
            setFlash('danger', 'Zahtev za uplatu nije poslat.');
        } else {
            setFlash('success', 'Zahtev poslat. Uplati ' . formatCredits((int)$deposit['amount']) . ' sa svrhom KR-' . (int)$deposit['id'] . '.');
        }
        header('Location: /nalog.php?tab=krediti');
        exit;
    }

    if ($action === 'mark_notifications') {
        markAllNotificationsRead($userId);
        setFlash('success', 'Obaveštenja su označena kao pročitana.');
        header('Location: /nalog.php?tab=obavestenja');
        exit;
    }

    if ($action === 'delete_notification') {
        $nId = (int)($_POST['notification_id'] ?? 0);
        if ($nId > 0) {
            deleteNotification($nId, $userId);
        }
        header('Location: /nalog.php?tab=obavestenja');
        exit;
    }

    if ($action === 'delete_all_notifications') {
        $deleted = deleteAllNotificationsForUser($userId);
        setFlash('success', 'Obrisano ' . $deleted . ' obaveštenja.');
        header('Location: /nalog.php?tab=obavestenja');
        exit;
    }

    if ($action === 'verify_email') {
        $profileNow = findUserById($userId) ?? $profile;
        if (isEmailVerified($profileNow)) {
            setFlash('success', 'Email je već potvrđen.');
        } elseif (trim((string)($profileNow['email'] ?? '')) === '') {
            setFlash('danger', 'Prvo unesi email pa sačuvaj profil.');
        } elseif (sendEmailVerification($userId)) {
            setFlash('success', 'Poslat je email sa linkom za potvrdu.');
        } else {
            setFlash('danger', 'Email nije poslat. Proveri adresu i admin podešavanja.');
        }
        header('Location: /nalog.php?tab=podesavanja');
        exit;
    }

    if ($action === 'verify_phone') {
        $profileNow = findUserById($userId) ?? $profile;
        if (isPhoneVerified($profileNow)) {
            setFlash('success', 'Telefon je već potvrđen.');
        } else {
            $_SESSION['pending_phone_verify_user_id'] = $userId;
            $result = sendUserOtp($userId, 'phone_verify');
            if (!empty($result['ok'])) {
                setFlash('success', 'SMS kod je poslat.');
                header('Location: /verify-phone.php');
                exit;
            }
            setFlash('danger', (string)($result['error'] ?? 'SMS nije poslat.'));
        }
        header('Location: /nalog.php?tab=profil');
        exit;
    }

    if ($action === 'telegram_link') {
        if (!telegramEnabled()) {
            setFlash('danger', 'Telegram notifikacije trenutno nisu dostupne.');
        } else {
            $link = startTelegramLink($userId);
            if ($link && trim((string)($link['bot_link'] ?? '')) !== '') {
                setFlash('success', 'Preusmeren si na Telegram bot. Klikni Start za povezivanje.');
                header('Location: ' . (string)$link['bot_link']);
                exit;
            } elseif ($link) {
                setFlash('success', 'Telegram kod je generisan. Pošalji ga botu da povežeš nalog.');
            } else {
                setFlash('danger', 'Generisanje Telegram koda nije uspelo.');
            }
        }
        header('Location: /nalog.php?tab=podesavanja');
        exit;
    }

    if ($action === 'telegram_unlink') {
        if (unlinkTelegram($userId)) {
            setFlash('success', 'Telegram nalog je odvezan.');
        } else {
            setFlash('danger', 'Odvezivanje Telegram naloga nije uspelo.');
        }
        header('Location: /nalog.php?tab=podesavanja');
        exit;
    }

    if ($action === 'telegram_test') {
        $sent = sendUserTelegramNotification(
            $userId,
            'system',
            'Test Telegram poruke',
            'Povezivanje je uspešno i Telegram notifikacije rade.',
            '/nalog.php?tab=podesavanja'
        );
        setFlash($sent ? 'success' : 'danger', $sent ? 'Test poruka je poslata na Telegram.' : 'Test poruka nije poslata. Proveri povezivanje.');
        header('Location: /nalog.php?tab=podesavanja');
        exit;
    }

    if ($action === 'request_business') {
        $result = requestBusinessVerification($userId);
        if (!empty($result['ok'])) {
            setFlash('success', 'Zahtev za bedž firme je poslat. Čeka admin potvrdu.');
        } else {
            setFlash('danger', (string)($result['error'] ?? 'Zahtev nije poslat.'));
        }
        header('Location: /nalog.php?tab=profil');
        exit;
    }

    if ($action === 'buy_shop_page') {
        $result = storefrontPurchase($userId);
        if (!empty($result['ok'])) {
            setFlash('success', 'Mini stranica je aktivirana (−' . formatCredits((int)$result['cost']) . ') i važi ' . (int)$result['days'] . ' dana.');
        } else {
            setFlash('danger', (string)($result['error'] ?? 'Aktivacija mini stranice nije uspela.'));
        }
        header('Location: /nalog.php?tab=mini_sajt');
        exit;
    }

    if ($action === 'save_shop_page') {
        $freshUser = findUserById($userId) ?? $profile;
        if (!storefrontEnabled()) {
            setFlash('danger', 'Mini stranica trenutno nije dostupna.');
        } elseif (!storefrontIsActive($freshUser)) {
            setFlash('danger', 'Prvo aktiviraj mini stranicu kupovinom paketa.');
        } else {
            $payload = storefrontPayloadFromInput($_POST);
            $payload['shop_page_cover'] = handleStorefrontCoverUpload($userId, (string)($freshUser['shop_page_cover'] ?? ''));
            $payload['shop_page_gallery'] = handleStorefrontGalleryUploads($userId, (array)($freshUser['shop_page_gallery'] ?? []));
            if (patchUser($userId, $payload)) {
                setFlash('success', 'Mini stranica je sačuvana.');
            } else {
                setFlash('danger', 'Izmene mini stranice nisu sačuvane.');
            }
        }
        header('Location: /nalog.php?tab=mini_sajt');
        exit;
    }

    if ($action === 'save_search') {
        $created = createSavedSearch($userId, $_POST, trim((string)($_POST['name'] ?? '')), !empty($_POST['alert_enabled']));
        if ($created) {
            setFlash('success', 'Pretraga je sačuvana' . (!empty($created['alert_enabled']) ? ' sa alertom.' : '.'));
            header('Location: /nalog.php?tab=pretrage');
        } else {
            setFlash('danger', 'Pretraga nije sačuvana. Izaberi bar jedan filter (max 20 pretraga).');
            header('Location: /index.php?' . buildFilterQuery(savedSearchFiltersFromInput($_POST)));
        }
        exit;
    }

    if ($action === 'toggle_search_alert') {
        $sid = (int)($_POST['search_id'] ?? 0);
        $row = findSavedSearch($sid);
        if ($row && (int)($row['user_id'] ?? 0) === $userId) {
            updateSavedSearch($sid, $userId, ['alert_enabled' => empty($row['alert_enabled'])]);
            setFlash('success', 'Alert je ažuriran.');
        } else {
            setFlash('danger', 'Pretraga nije pronađena.');
        }
        header('Location: /nalog.php?tab=pretrage');
        exit;
    }

    if ($action === 'delete_search') {
        $sid = (int)($_POST['search_id'] ?? 0);
        if (deleteSavedSearch($sid, $userId)) {
            setFlash('success', 'Pretraga je obrisana.');
        } else {
            setFlash('danger', 'Brisanje nije uspelo.');
        }
        header('Location: /nalog.php?tab=pretrage');
        exit;
    }

    if ($action === 'save_notification_channels') {
        $ok = updateUserProfile($userId, [
            'notify_email' => !empty($_POST['notify_email']),
            'notify_telegram' => !empty($_POST['notify_telegram']),
            'notify_telegram_messages' => !empty($_POST['notify_telegram_messages']),
            'notify_telegram_alerts' => !empty($_POST['notify_telegram_alerts']),
            'notify_telegram_system' => !empty($_POST['notify_telegram_system']),
            'notify_push' => !empty($_POST['notify_push']),
        ]);
        setFlash($ok ? 'success' : 'danger', $ok ? 'Podešavanja notifikacija su sačuvana.' : 'Podešavanja nisu sačuvana.');
        header('Location: /nalog.php?tab=podesavanja');
        exit;
    }

    if ($action === 'shop_category_add') {
        $result = addShopCategory($userId, (string)($_POST['name'] ?? ''));
        $msg = match ($result['error'] ?? '') {
            'forbidden' => 'Kategorije izloga su dostupne verifikovanim prodavcima.',
            'name' => 'Unesi naziv kategorije (min. 2 karaktera).',
            'limit' => 'Maksimalno ' . shopCategoriesMax() . ' kategorija.',
            'duplicate' => 'Kategorija sa tim nazivom već postoji.',
            default => !empty($result['ok']) ? 'Kategorija je dodata.' : 'Kategorija nije sačuvana.',
        };
        setFlash(!empty($result['ok']) ? 'success' : 'danger', $msg);
        header('Location: /nalog.php?tab=profil#shop-categories');
        exit;
    }

    if ($action === 'shop_category_rename') {
        $result = renameShopCategory($userId, (string)($_POST['category_id'] ?? ''), (string)($_POST['name'] ?? ''));
        $msg = match ($result['error'] ?? '') {
            'forbidden' => 'Kategorije izloga su dostupne verifikovanim prodavcima.',
            'name' => 'Unesi validan naziv.',
            'duplicate' => 'Kategorija sa tim nazivom već postoji.',
            'missing' => 'Kategorija nije pronađena.',
            default => !empty($result['ok']) ? 'Kategorija je ažurirana.' : 'Izmena nije sačuvana.',
        };
        setFlash(!empty($result['ok']) ? 'success' : 'danger', $msg);
        header('Location: /nalog.php?tab=profil#shop-categories');
        exit;
    }

    if ($action === 'shop_category_delete') {
        $result = deleteShopCategory($userId, (string)($_POST['category_id'] ?? ''));
        $msg = match ($result['error'] ?? '') {
            'forbidden' => 'Kategorije izloga su dostupne verifikovanim prodavcima.',
            'missing' => 'Kategorija nije pronađena.',
            default => !empty($result['ok']) ? 'Kategorija je obrisana. Oglasi ostaju bez te kategorije.' : 'Brisanje nije uspelo.',
        };
        setFlash(!empty($result['ok']) ? 'success' : 'danger', $msg);
        header('Location: /nalog.php?tab=profil#shop-categories');
        exit;
    }

    if ($action === 'shop_category_move') {
        $dir = (int)($_POST['direction'] ?? 0);
        $result = moveShopCategory($userId, (string)($_POST['category_id'] ?? ''), $dir < 0 ? -1 : 1);
        if (empty($result['ok']) && ($result['error'] ?? '') === 'forbidden') {
            setFlash('danger', 'Kategorije izloga su dostupne verifikovanim prodavcima.');
        }
        header('Location: /nalog.php?tab=profil#shop-categories');
        exit;
    }

    $phoneInput = trim((string)($_POST['phone'] ?? ''));
    if ($phoneInput !== '' && normalizePhoneRs($phoneInput) === null) {
        setFlash('danger', 'Unesi validan srpski mobilni broj (npr. 06x xxx xxxx).');
        header('Location: /nalog.php?tab=profil');
        exit;
    }

    $accountTypePost = trim((string)($_POST['account_type'] ?? 'private')) === 'business' ? 'business' : 'private';
    $shopName = $accountTypePost === 'business'
        ? trim((string)($_POST['shop_name'] ?? ''))
        : trim((string)($_POST['shop_name_private'] ?? $_POST['shop_name'] ?? ''));
    $shopBio = $accountTypePost === 'business'
        ? trim((string)($_POST['shop_bio'] ?? ''))
        : trim((string)($_POST['shop_bio_private'] ?? $_POST['shop_bio'] ?? ''));

    $ok = updateUserProfile($userId, [
        'full_name' => trim((string)($_POST['full_name'] ?? '')),
        'phone' => $phoneInput,
        'email' => trim((string)($_POST['email'] ?? '')),
        'shop_name' => $shopName,
        'shop_bio' => $shopBio,
        'shop_slug' => trim((string)($_POST['shop_slug'] ?? '')),
        'location' => trim((string)($_POST['location'] ?? '')),
        'account_type' => $accountTypePost,
        'business_kind' => trim((string)($_POST['business_kind'] ?? '')),
        'pib' => trim((string)($_POST['pib'] ?? '')),
    ]);
    if (!$ok) {
        setFlash('danger', 'Profil nije ažuriran. Proveri telefon, PIB ili URL izloga (zauzet / neispravan).');
    } else {
        $fresh = findUserById($userId) ?? $profile;
        $logoMsg = '';
        if (canUploadShopLogo($fresh)) {
            $logoResult = handleShopLogoUpload($userId, userShopLogoUrl($fresh) ?: null);
            if (empty($logoResult['ok'])) {
                setFlash('danger', (string)($logoResult['error'] ?? 'Logo nije sačuvan.'));
                header('Location: /nalog.php?tab=profil#shop-logo');
                exit;
            }
            if (!empty($logoResult['changed'])) {
                patchUser($userId, ['shop_logo' => $logoResult['url'] ?? '']);
                $logoMsg = $logoResult['url'] ? ' Logo je sačuvan.' : ' Logo je uklonjen.';
            }
        }
        $fresh = findUserById($userId);
        if ($fresh && !isPhoneVerified($fresh) && normalizePhoneRs((string)($fresh['phone'] ?? '')) !== null) {
            setFlash('success', 'Profil je ažuriran. Potvrdi novi broj SMS kodom.' . $logoMsg);
        } else {
            setFlash('success', 'Profil je ažuriran.' . $logoMsg);
        }
    }
    header('Location: /nalog.php?tab=profil');
    exit;
}

$tab = trim((string)($_GET['tab'] ?? 'pregled'));
if (!in_array($tab, ['pregled', 'profil', 'oglasi', 'obavestenja', 'podesavanja', 'top', 'krediti', 'pretrage', 'statistika', 'mini_sajt'], true)) {
    $tab = 'pregled';
}

$myAds = getAdsByUserId($userId);
$activeAds = array_values(array_filter($myAds, static fn($a) => (int)($a['is_active'] ?? 0) === 1 && empty($a['is_sold'])));
$soldAds = array_values(array_filter($myAds, static fn($a) => !empty($a['is_sold'])));
$inactiveAds = array_values(array_filter($myAds, static fn($a) => (int)($a['is_active'] ?? 0) !== 1));
$unread = !empty($site['enable_messages']) ? getUnreadMessageCount($userId) : 0;
syncStaleMessageNotifications($userId);
$notifications = getNotificationsForUser($userId);
$unreadNotifs = getUnreadNotificationCount($userId);
$savedSearches = getSavedSearchesForUser($userId);
$sellerStats = sumAdStatsForUser($userId, 30);
$shopLink = shopUrlForUser($profile);
$shopCategories = getShopCategories($profile);
$canShopCategories = canManageShopCategories($profile);
$summary = getSellerRatingSummary($userId);
$host = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$fullShopUrl = $host . $shopLink;
$displayName = (string)(($profile['shop_name'] ?? '') ?: ($profile['full_name'] ?? $profile['username'] ?? 'Korisnik'));
$initials = mb_strtoupper(mb_substr($displayName, 0, 1) . mb_substr(trim(strrchr($displayName, ' ') ?: ''), 0, 1));
if (mb_strlen($initials) < 1) {
    $initials = '?';
}
$shopLogoUrl = userShopLogoUrl($profile);
$canShopLogo = canUploadShopLogo($profile);
$expiryOn = adExpiryEnabled();
$warningDays = adExpiryWarningDays();
$topOn = topPurchaseEnabled();
$topPackages = $topOn ? topPackages() : [];
$topPaymentInfo = (string)(siteSettings()['top_payment_info'] ?? '');
$creditsOn = creditsEnabled();
$userCredits = getUserCredits($userId);
$creditDeposits = $creditsOn ? getCreditDepositsForUser($userId) : [];
$creditTx = $creditsOn ? getCreditTransactionsForUser($userId, 15) : [];
$creditAmounts = $creditsOn ? creditTopupAmounts() : [];
$creditPayInfo = $creditsOn ? creditPaymentInfo() : '';
$storefrontOn = storefrontEnabled();
$storefrontPrice = storefrontPriceCredits();
$storefrontDays = storefrontDurationDays();
$storefrontActive = storefrontIsActive($profile);
$storefrontUntilTs = strtotime((string)($profile['shop_page_until'] ?? ''));
$storefrontUntilLabel = $storefrontUntilTs ? date('d.m.Y.', $storefrontUntilTs) : '';
$storefrontPublicUrl = storefrontUrlForUser($profile);
$telegramOn = telegramEnabled();
$telegramChatId = trim((string)($profile['telegram_chat_id'] ?? ''));
$telegramLinked = $telegramChatId !== '';
$telegramUsername = trim((string)($profile['telegram_username'] ?? ''));
$telegramLinkCode = trim((string)($profile['telegram_link_code'] ?? ''));
$telegramLinkExpRaw = (string)($profile['telegram_link_expires_at'] ?? '');
$telegramLinkExpTs = strtotime($telegramLinkExpRaw);
$telegramCodeActive = $telegramLinkCode !== '' && $telegramLinkExpTs !== false && $telegramLinkExpTs > time();
$telegramBotUsername = telegramBotUsername();
$telegramBotLink = $telegramBotUsername !== '' ? ('https://t.me/' . $telegramBotUsername) : '';
$telegramConnectLink = ($telegramCodeActive && $telegramBotUsername !== '')
    ? ('https://t.me/' . $telegramBotUsername . '?start=link_' . rawurlencode($telegramLinkCode))
    : '';
if ($tab === 'mini_sajt' && !$storefrontOn) {
    $tab = 'profil';
}

$pageTitle = 'Moj nalog — KupiTelefon';
$activePage = 'nalog';
$showSearch = false;
$bodyClass = 'page-account';

require __DIR__ . '/partials/layout-start.php';
?>

<div class="main-wrap">
    <main class="content account-page">
        <div class="breadcrumb"><a href="/index.php">Početna</a> › Moj nalog</div>

        <?php
        $statActive = count($activeAds);
        $statSold = count($soldAds);
        $statTotal = count($myAds);
        $statInactive = max(0, $statTotal - $statActive - $statSold);
        ?>
        <section class="account-hero">
            <div class="account-hero-main">
                <?= renderShopAvatarHtml($profile, $initials, 'account-avatar') ?>
                <div class="account-hero-info">
                    <div class="account-name-row">
                        <h1 class="account-name"><?= h($displayName) ?></h1>
                        <div class="account-name-badges"><?= renderSellerBadges($profile) ?></div>
                    </div>
                    <div class="account-rep"><?= renderReputation($summary, shopReviewsUrl($profile)) ?></div>
                    <a class="account-izlog-link" href="<?= h($shopLink) ?>">Otvori izlog →</a>
                </div>
            </div>
            <div class="account-hero-actions">
                <a class="btn-call account-hero-primary" href="/ad_form.php">+ Novi oglas</a>
                <?php if ($creditsOn): ?>
                    <a class="account-hero-credits" href="?tab=krediti">+ Dopuni kredit</a>
                <?php else: ?>
                    <a class="account-hero-credits" href="?tab=profil">Izmeni profil</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="account-pulse" aria-label="Pregled stanja">
            <a class="account-pulse-item" href="?tab=oglasi">
                <strong><?= $statActive ?></strong>
                <span>aktivnih</span>
            </a>
            <?php if (!empty($site['enable_messages'])): ?>
                <a class="account-pulse-item<?= $unread > 0 ? ' has-count' : '' ?>" href="/poruke.php">
                    <strong><?= (int)$unread ?></strong>
                    <span>poruka</span>
                </a>
            <?php endif; ?>
            <a class="account-pulse-item<?= $unreadNotifs > 0 ? ' has-count' : '' ?>" href="?tab=obavestenja">
                <strong><?= (int)$unreadNotifs ?></strong>
                <span>obaveštenja</span>
            </a>
            <?php if ($creditsOn): ?>
                <a class="account-pulse-item account-pulse-item--credits" href="?tab=krediti">
                    <strong><?= number_format($userCredits, 0, ',', '.') ?></strong>
                    <span>din</span>
                </a>
            <?php else: ?>
                <a class="account-pulse-item" href="?tab=oglasi">
                    <strong><?= $statTotal ?></strong>
                    <span>ukupno</span>
                </a>
            <?php endif; ?>
        </section>
        <?php if ($statInactive > 0 && $tab === 'pregled'): ?>
            <p class="account-pulse-note"><?= $statInactive ?> neaktivnih (isključeni ili istekli)</p>
        <?php endif; ?>

        <nav class="account-tabs" aria-label="Sekcije naloga">
            <a href="?tab=pregled" class="<?= in_array($tab, ['pregled', 'statistika'], true) ? 'active' : '' ?>"<?= $tab === 'pregled' ? ' aria-current="page"' : '' ?>>Pregled</a>
            <a href="?tab=oglasi" class="<?= $tab === 'oglasi' ? 'active' : '' ?>"<?= $tab === 'oglasi' ? ' aria-current="page"' : '' ?>>Oglasi</a>
            <?php if ($creditsOn): ?>
                <a href="?tab=krediti" class="<?= $tab === 'krediti' ? 'active' : '' ?>"<?= $tab === 'krediti' ? ' aria-current="page"' : '' ?>>Krediti</a>
            <?php endif; ?>
            <a href="?tab=obavestenja" class="<?= $tab === 'obavestenja' ? 'active' : '' ?>"<?= $tab === 'obavestenja' ? ' aria-current="page"' : '' ?>>Obaveštenja<?php if ($unreadNotifs > 0): ?> <span class="account-tab-badge"><?= (int)$unreadNotifs ?></span><?php endif; ?></a>
            <a href="?tab=pretrage" class="<?= $tab === 'pretrage' ? 'active' : '' ?>"<?= $tab === 'pretrage' ? ' aria-current="page"' : '' ?>>Pretrage</a>
            <a href="?tab=profil" class="<?= in_array($tab, ['profil', 'podesavanja', 'mini_sajt'], true) ? 'active' : '' ?>"<?= $tab === 'profil' ? ' aria-current="page"' : '' ?>>Profil</a>
        </nav>
        <?php if (in_array($tab, ['pregled', 'statistika'], true)): ?>
            <div class="account-subtabs" role="navigation" aria-label="Pregled i statistika">
                <a href="?tab=pregled" class="<?= $tab === 'pregled' ? 'is-active' : '' ?>">Nedavni oglasi</a>
                <a href="?tab=statistika" class="<?= $tab === 'statistika' ? 'is-active' : '' ?>">📊 Statistika</a>
            </div>
        <?php elseif (in_array($tab, ['profil', 'podesavanja', 'mini_sajt'], true)): ?>
            <div class="account-subtabs" role="navigation" aria-label="Profil i podešavanja">
                <a href="?tab=profil" class="<?= $tab === 'profil' ? 'is-active' : '' ?>">Podaci profila</a>
                <a href="?tab=podesavanja" class="<?= $tab === 'podesavanja' ? 'is-active' : '' ?>">⚙ Podešavanja i lozinka</a>
                <?php if ($storefrontOn): ?>
                    <a href="?tab=mini_sajt" class="<?= $tab === 'mini_sajt' ? 'is-active' : '' ?>">🌐 Mini sajt</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($tab === 'pregled'): ?>
            <section class="account-recent">
                <div class="account-section-head">
                    <h2>Nedavni oglasi</h2>
                    <a href="?tab=oglasi">Vidi sve</a>
                </div>
                <?php if (!$myAds): ?>
                    <div class="account-empty">
                        <p>Još nemaš oglasa.</p>
                        <a class="btn-call" href="/ad_form.php" style="display:inline-block;width:auto;margin-top:10px;">Postavi prvi oglas</a>
                    </div>
                <?php else: ?>
                    <div class="account-ad-list">
                        <?php foreach (array_slice($myAds, 0, 4) as $ad): ?>
                            <?php
                            $statusLabel = !empty($ad['is_sold']) ? 'Prodato' : ((int)($ad['is_active'] ?? 0) === 1 ? 'Aktivan' : 'Neaktivan');
                            $statusClass = !empty($ad['is_sold']) ? 'is-sold' : ((int)($ad['is_active'] ?? 0) === 1 ? 'is-active' : 'is-off');
                            $daysLeft = $expiryOn ? adDaysRemaining($ad) : null;
                            $primaryImg = adPrimaryImage($ad);
                            $thumbUrl = $primaryImg ? adListingThumbUrl($primaryImg) : '';
                            ?>
                            <div class="account-ad-row account-ad-row--compact">
                                <a href="/oglas.php?id=<?= (int)$ad['id'] ?>" class="account-ad-thumb" aria-hidden="true" tabindex="-1">
                                    <?php if ($thumbUrl !== ''): ?>
                                        <img src="<?= h($thumbUrl) ?>" alt="" width="56" height="56" loading="lazy" decoding="async">
                                    <?php else: ?>
                                        <span class="account-ad-thumb-empty"></span>
                                    <?php endif; ?>
                                </a>
                                <div class="account-ad-main">
                                    <a href="/oglas.php?id=<?= (int)$ad['id'] ?>" class="account-ad-title"><?= h((string)$ad['title']) ?></a>
                                    <div class="account-ad-meta">
                                        <span><?= h(formatAdPrice($ad)) ?></span>
                                        <span class="account-ad-status <?= $statusClass ?>"><?= h($statusLabel) ?></span>
                                        <?php if ($daysLeft !== null && (int)($ad['is_active'] ?? 0) === 1 && empty($ad['is_sold'])): ?>
                                            <span class="account-expiry <?= $daysLeft <= $warningDays ? 'is-warn' : '' ?>">
                                                <?= $daysLeft > 0 ? 'Još ' . $daysLeft . ' d.' : 'Ističe danas' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="account-ad-actions">
                                    <a class="btn-sm btn-sm-primary" href="/ad_form.php?id=<?= (int)$ad['id'] ?>">Izmeni</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="account-share-compact">
                <div class="account-share-compact-label">
                    <strong>Podeli izlog</strong>
                    <span>Jedan link za kupce</span>
                </div>
                <div class="account-share-row">
                    <input type="text" class="shop-link-input" readonly value="<?= h($fullShopUrl) ?>" data-copy-full aria-label="Link izloga">
                    <button type="button" class="btn-message" data-copy-link data-copy-url="<?= h($shopLink) ?>">Kopiraj</button>
                </div>
            </section>

            <?php if ($topOn && $activeAds): ?>
                <a class="account-top-hint" href="?tab=top">Istakni oglas (TOP) →</a>
            <?php endif; ?>

        <?php elseif ($tab === 'oglasi'): ?>
            <?php
            $adSearchQ = trim((string)($_GET['q'] ?? ''));
            $adSearchStatus = trim((string)($_GET['status'] ?? ''));
            if (!in_array($adSearchStatus, ['active', 'sold', 'inactive', ''], true)) {
                $adSearchStatus = '';
            }
            $oglasiAds = $myAds;
            if ($adSearchStatus === 'active') {
                $oglasiAds = array_values(array_filter($oglasiAds, static fn($a) => (int)($a['is_active'] ?? 0) === 1 && empty($a['is_sold'])));
            } elseif ($adSearchStatus === 'sold') {
                $oglasiAds = array_values(array_filter($oglasiAds, static fn($a) => !empty($a['is_sold'])));
            } elseif ($adSearchStatus === 'inactive') {
                $oglasiAds = array_values(array_filter($oglasiAds, static fn($a) => (int)($a['is_active'] ?? 0) !== 1 && empty($a['is_sold'])));
            }
            if ($adSearchQ !== '' && function_exists('searchTokens')) {
                $tokens = searchTokens($adSearchQ);
                $idExact = ctype_digit($adSearchQ) ? (int)$adSearchQ : 0;
                $matched = [];
                foreach ($oglasiAds as $ad) {
                    if ($idExact > 0 && (int)($ad['id'] ?? 0) === $idExact) {
                        $matched[] = $ad;
                        continue;
                    }
                    if ($tokens === []) {
                        continue;
                    }
                    $score = scoreAdAgainstTokens($ad, $tokens);
                    if ($score >= 0) {
                        $matched[] = $ad;
                    }
                }
                $oglasiAds = $matched;
            }
            $countAll = count($myAds);
            $countActive = 0;
            $countSold = 0;
            $countInactive = 0;
            foreach ($myAds as $mAd) {
                if (!empty($mAd['is_sold'])) {
                    $countSold++;
                } elseif ((int)($mAd['is_active'] ?? 0) === 1) {
                    $countActive++;
                } else {
                    $countInactive++;
                }
            }
            $buildMyAdsUrl = static function (string $st) use ($adSearchQ): string {
                $params = ['tab' => 'oglasi'];
                if ($st !== '') {
                    $params['status'] = $st;
                }
                if ($adSearchQ !== '') {
                    $params['q'] = $adSearchQ;
                }
                return '/nalog.php?' . http_build_query($params);
            };
            ?>
            <section class="form-card my-ads-panel">
                <div class="my-ads-head">
                    <div class="my-ads-head-text">
                        <div class="my-ads-title-row">
                            <h2>Moji oglasi</h2>
                            <span class="my-ads-count-pill"><?= $countAll ?></span>
                        </div>
                        <?php if ($expiryOn): ?>
                            <p class="my-ads-sub">Oglas traje <?= adMaxActiveDays() ?> dana · Obnova produžava rok i vraća oglas na vrh liste.</p>
                        <?php endif; ?>
                    </div>
                    <div class="my-ads-head-actions">
                        <a class="my-ads-btn-quick" href="/ad_form.php?more=1" title="Tip, grad i telefon se pamte za sledeći oglas">⚡ Brzi unos</a>
                        <a class="my-ads-btn-new" href="/ad_form.php">+ Novi oglas</a>
                    </div>
                </div>

                <?php if ($myAds): ?>
                    <div class="my-ads-toolbar">
                        <nav class="my-ads-pills" aria-label="Filter po statusu">
                            <a class="my-ads-pill <?= $adSearchStatus === '' ? 'is-active' : '' ?>" href="<?= h($buildMyAdsUrl('')) ?>">Svi <span>(<?= $countAll ?>)</span></a>
                            <a class="my-ads-pill <?= $adSearchStatus === 'active' ? 'is-active' : '' ?>" href="<?= h($buildMyAdsUrl('active')) ?>">Aktivni <span>(<?= $countActive ?>)</span></a>
                            <a class="my-ads-pill <?= $adSearchStatus === 'sold' ? 'is-active' : '' ?>" href="<?= h($buildMyAdsUrl('sold')) ?>">Prodato <span>(<?= $countSold ?>)</span></a>
                            <a class="my-ads-pill <?= $adSearchStatus === 'inactive' ? 'is-active' : '' ?>" href="<?= h($buildMyAdsUrl('inactive')) ?>">Neaktivni <span>(<?= $countInactive ?>)</span></a>
                        </nav>
                        <form class="my-ads-search" method="GET" action="/nalog.php">
                            <input type="hidden" name="tab" value="oglasi">
                            <?php if ($adSearchStatus !== ''): ?>
                                <input type="hidden" name="status" value="<?= h($adSearchStatus) ?>">
                            <?php endif; ?>
                            <input
                                class="my-ads-search-input"
                                type="search"
                                name="q"
                                value="<?= h($adSearchQ) ?>"
                                placeholder="Pretraži svoje oglase (naslov, model, grad, ID…)"
                                aria-label="Pretraga mojih oglasa"
                            >
                            <button class="my-ads-btn-search" type="submit">Traži</button>
                            <?php if ($adSearchQ !== '' || $adSearchStatus !== ''): ?>
                                <a class="my-ads-btn-reset" href="/nalog.php?tab=oglasi">Poništi</a>
                            <?php endif; ?>
                        </form>
                        <?php if ($adSearchQ !== '' || $adSearchStatus !== ''): ?>
                            <p class="my-ads-result-note">Prikazano <?= count($oglasiAds) ?> od <?= $countAll ?> oglasa.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php
                $justPublishedId = (int)($_SESSION['kt_just_published_ad_id'] ?? 0);
                if ($justPublishedId > 0) {
                    unset($_SESSION['kt_just_published_ad_id']);
                }
                $justPublishedAd = $justPublishedId > 0 ? getAdById($justPublishedId) : null;
                if (is_array($justPublishedAd) && (int)($justPublishedAd['created_by'] ?? 0) === $userId):
                    $jpUrl = absoluteUrl(adUrl($justPublishedAd));
                    $jpStoryUrl = '/oglas_story.php?id=' . $justPublishedId;
                ?>
                    <div class="story-publish-card" role="region" aria-label="Podeli oglas na Story">
                        <img
                            class="story-publish-preview"
                            src="<?= h($jpStoryUrl) ?>"
                            alt="Story kartica oglasa"
                            width="90"
                            height="160"
                            loading="eager"
                        >
                        <div class="story-publish-body">
                            <div class="story-publish-title">🎉 Oglas je objavljen! Podeli na Story</div>
                            <p class="story-publish-sub">
                                Preuzmi gotovu 9:16 sliku za Instagram Story, Viber ili WhatsApp i prodaj telefon još brže.
                            </p>
                            <div class="story-publish-actions">
                                <a
                                    class="btn-sm btn-sm-primary"
                                    href="<?= h($jpStoryUrl . '&download=1') ?>"
                                    data-story-card
                                    data-story-url="<?= h($jpStoryUrl) ?>"
                                    data-story-title="<?= h((string)$justPublishedAd['title']) ?>"
                                    data-story-link="<?= h($jpUrl) ?>"
                                >📲 Podeli / Preuzmi za Story</a>
                                <a class="btn-sm" href="<?= h(adUrl($justPublishedAd)) ?>">Pogledaj oglas</a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!$myAds): ?>
                    <div class="account-empty">
                        <p>Nemaš objavljenih oglasa.</p>
                        <a class="btn-call" href="/ad_form.php" style="display:inline-block;width:auto;margin-top:10px;">Postavi oglas</a>
                    </div>
                <?php elseif (!$oglasiAds): ?>
                    <div class="account-empty">
                        <p>Nema oglasa za ovu pretragu.</p>
                        <a class="btn-sm" href="/nalog.php?tab=oglasi">Prikaži sve</a>
                    </div>
                <?php else: ?>
                    <div class="my-ads-list">
                        <?php foreach ($oglasiAds as $ad): ?>
                            <?php
                            $type = getAdType($ad);
                            $isSoldAd = !empty($ad['is_sold']);
                            $statusLabel = $isSoldAd ? 'Prodato' : ((int)($ad['is_active'] ?? 0) === 1 ? 'Aktivan' : 'Neaktivan');
                            $statusClass = $isSoldAd ? 'is-sold' : ((int)($ad['is_active'] ?? 0) === 1 ? 'is-active' : 'is-off');
                            $img = adPrimaryListingThumb($ad);
                            $daysLeft = $expiryOn ? adDaysRemaining($ad) : null;
                            $topActive = isAdTopActive($ad);
                            $hiActive = isAdHighlighted($ad);
                            $canPromote = $topOn && !$isSoldAd && (int)($ad['is_active'] ?? 0) === 1;
                            $canObnova = !$isSoldAd;
                            $renewCost = adRenewalCredits();
                            $hiCost = highlightCredits();
                            $rsdPrice = (!isAdPriceOpen($ad) && function_exists('formatAdPriceRsd')) ? formatAdPriceRsd($ad) : '';
                            $dealInfo = (!$isSoldAd && function_exists('adPriceDealInfo')) ? adPriceDealInfo($ad) : null;
                            ?>
                            <article class="account-ad-row my-ad-card <?= $hiActive ? 'is-highlighted-row' : '' ?> <?= $isSoldAd ? 'is-sold-card' : '' ?>">
                                <div class="my-ad-top">
                                    <a href="/oglas.php?id=<?= (int)$ad['id'] ?>" class="my-ad-thumb" aria-hidden="true" tabindex="-1">
                                        <?php if ($img): ?>
                                            <img class="my-ad-thumb-img" src="<?= h($img) ?>" alt="" width="74" height="74" loading="lazy">
                                        <?php else: ?>
                                            <span class="my-ad-thumb-letter"><?= h(mb_strtoupper(mb_substr(adCategoryLabel($ad), 0, 1))) ?></span>
                                        <?php endif; ?>
                                        <?php if ($topActive): ?>
                                            <span class="my-ad-thumb-top">TOP</span>
                                        <?php endif; ?>
                                    </a>
                                    <div class="my-ad-info">
                                        <div class="my-ad-title-price">
                                            <a href="/oglas.php?id=<?= (int)$ad['id'] ?>" class="my-ad-title"><?= h((string)$ad['title']) ?></a>
                                            <div class="my-ad-price-col">
                                                <div class="my-ad-price"><?= h(formatAdPrice($ad)) ?></div>
                                                <?php if ($rsdPrice !== ''): ?>
                                                    <div class="my-ad-price-rsd"><?= h($rsdPrice) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="my-ad-meta-row">
                                            <span class="my-ad-status-pill <?= $statusClass ?>"><?= h($statusLabel) ?></span>
                                            <?php if ($hiActive): ?>
                                                <span class="my-ad-status-pill is-hi">Istaknut</span>
                                            <?php endif; ?>
                                            <?php if (is_array($dealInfo)): ?>
                                                <span class="my-ad-status-pill <?= ($dealInfo['tier'] ?? '') === 'top' ? 'is-deal-top' : 'is-deal' ?>">
                                                    <?= ($dealInfo['tier'] ?? '') === 'top' ? '🔥 ' : '✓ ' ?><?= h((string)$dealInfo['short_label']) ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="my-ad-meta-dot">· <?= h(adCategoryLabel($ad)) ?></span>
                                            <?php if (trim((string)($ad['location'] ?? '')) !== ''): ?>
                                                <span class="my-ad-meta-dot">· <?= h((string)$ad['location']) ?></span>
                                            <?php endif; ?>
                                            <span class="my-ad-meta-dot">· 👁 <?= (int)($ad['views'] ?? 0) ?></span>
                                            <?php if (!empty($ad['expires_at']) && $expiryOn && $daysLeft !== null && (int)($ad['is_active'] ?? 0) === 1 && !$isSoldAd): ?>
                                                <span class="my-ad-meta-dot <?= $daysLeft <= $warningDays ? 'is-warn' : '' ?>">
                                                    · <?= $daysLeft > 0 ? 'još ' . $daysLeft . ' d.' : 'ističe danas' ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="my-ad-bar">
                                    <div class="my-ad-bar-left">
                                        <a class="my-ad-act is-primary" href="/ad_form.php?id=<?= (int)$ad['id'] ?>">Izmeni</a>
                                        <?php if (!$isSoldAd): ?>
                                            <button
                                                type="button"
                                                class="my-ad-act"
                                                onclick="var f=document.getElementById('qp-<?= (int)$ad['id'] ?>');if(f){f.hidden=!f.hidden;if(!f.hidden){var i=f.querySelector('input[name=price]');if(i){i.focus();i.select();}}}"
                                                title="Brza izmena cene"
                                            >€ Cena</button>
                                        <?php endif; ?>
                                        <a
                                            class="my-ad-act is-story"
                                            href="/oglas_story.php?id=<?= (int)$ad['id'] ?>&download=1"
                                            data-story-card
                                            data-story-url="/oglas_story.php?id=<?= (int)$ad['id'] ?>"
                                            data-story-title="<?= h((string)$ad['title']) ?>"
                                            data-story-link="<?= h(absoluteUrl(adUrl($ad))) ?>"
                                            title="Preuzmi ili podeli 9:16 sliku za Story"
                                        >📲 Story</a>
                                        <?php if (isAdmin()): ?>
                                            <a class="my-ad-act" href="/oglas_share.php?id=<?= (int)$ad['id'] ?>&download=1" data-fb-card data-fb-caption="<?= h(adShareCardCaption($ad)) ?>" title="Preuzmi sliku za Facebook">FB slika</a>
                                        <?php endif; ?>
                                        <?php if ($canPromote): ?>
                                            <button type="button" class="my-ad-act is-promo" data-promo-toggle aria-expanded="false">⭐ Promocije</button>
                                        <?php endif; ?>
                                        <?php if ($canObnova && ($creditsOn || $expiryOn)): ?>
                                            <form method="POST" class="inline-form" onsubmit="return confirm('Obnoviti oglas<?= $creditsOn && $renewCost > 0 ? ' za ' . formatCredits($renewCost) : '' ?>?');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="obnova">
                                                <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
                                                <button type="submit" class="my-ad-act">↻ Obnova<?= $creditsOn && $renewCost > 0 ? ' (' . number_format($renewCost, 0, ',', '.') . ')' : '' ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" class="inline-form">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="sold">
                                            <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
                                            <button type="submit" class="my-ad-act"><?= $isSoldAd ? '↩ Vrati u prodaju' : '✓ Prodato' ?></button>
                                        </form>
                                    </div>
                                    <form method="POST" class="inline-form" onsubmit="return confirm('Trajno obrisati ovaj oglas? Ova radnja se ne može poništiti.');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_ad">
                                        <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
                                        <button type="submit" class="my-ad-act is-danger">Obriši</button>
                                    </form>
                                </div>

                                <?php if (!$isSoldAd): ?>
                                    <?php
                                    $curPriceVal = !isAdPriceOpen($ad) && (float)($ad['price'] ?? 0) > 0
                                        ? (string)(int)round((float)$ad['price'])
                                        : '';
                                    $curCurrency = adCurrency($ad);
                                    ?>
                                    <form method="POST" id="qp-<?= (int)$ad['id'] ?>" class="my-ad-quick-price" hidden>
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="quick_price">
                                        <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
                                        <span class="my-ad-qp-label">Nova cena:</span>
                                        <input
                                            type="number"
                                            name="price"
                                            min="0"
                                            step="1"
                                            value="<?= h($curPriceVal) ?>"
                                            placeholder="Prazno = dogovor"
                                            class="my-ad-qp-input"
                                            aria-label="Nova cena"
                                        >
                                        <select name="currency" class="my-ad-qp-curr" aria-label="Valuta">
                                            <option value="eur" <?= $curCurrency === 'eur' ? 'selected' : '' ?>>EUR (€)</option>
                                            <option value="rsd" <?= $curCurrency === 'rsd' ? 'selected' : '' ?>>RSD (din)</option>
                                        </select>
                                        <button type="submit" class="my-ad-act is-primary">Sačuvaj</button>
                                        <button type="button" class="my-ad-act" onclick="this.closest('form').hidden=true;">Otkaži</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($canPromote): ?>
                                    <?php
                                    $minPkgPrice = $topPackages ? min(array_map(static fn($p) => (int)$p['price'], $topPackages)) : 0;
                                    $canAffordAnyPkg = !$creditsOn || $userCredits >= $minPkgPrice;
                                    ?>
                                    <div class="promo-panel" data-promo-panel hidden>
                                        <div class="promo-panel-head">Aktiviraj promociju</div>
                                        <p class="form-hint">Saldo: <?= formatCredits($userCredits) ?><?= (!$canAffordAnyPkg) ? ' · <a href="?tab=krediti">Dopuni kredit</a>' : '' ?></p>
                                        <form method="POST" class="promo-panel-form" onsubmit="return confirm('Aktivirati TOP promociju za ovaj oglas? Krediti će biti skinuti sa salda.');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="buy_top">
                                            <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
                                            <select name="package_id" required <?= $canAffordAnyPkg ? '' : 'disabled' ?>>
                                                <?php foreach ($topPackages as $pkg): ?>
                                                    <?php $cost = (int)$pkg['price']; $ok = !$creditsOn || $userCredits >= $cost; ?>
                                                    <option value="<?= h((string)$pkg['id']) ?>" <?= $ok ? '' : 'disabled' ?>>
                                                        TOP <?= h((string)$pkg['label']) ?> — <?= $creditsOn ? formatCredits($cost) : formatPrice((float)$cost) ?>
                                                        <?= $ok ? '' : ' (nedovoljno)' ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn-sm btn-sm-primary" <?= $canAffordAnyPkg ? '' : 'disabled' ?>><?= $topActive ? 'Produži TOP' : 'Aktiviraj' ?></button>
                                        </form>
                                        <?php if ($hiCost > 0 && !$hiActive): ?>
                                            <form method="POST" class="promo-panel-form" style="margin-top:8px;" onsubmit="return confirm('Istaknuti oglas plavom bojom za <?= h(formatCredits($hiCost)) ?>?');">
                                                <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="highlight">
                                                    <input type="hidden" name="ad_id" value="<?= (int)$ad['id'] ?>">
                                                    <button type="submit" class="btn-sm" <?= ($creditsOn && $userCredits < $hiCost) ? 'disabled' : '' ?>>
                                                        + Istakni plavom (<?= formatCredits($hiCost) ?> / 7 dana)
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

        <?php elseif ($tab === 'top' && $topOn): ?>
            <section class="form-card account-top-buy">
                <h2>⭐ Promocije oglasa</h2>
                <?php if ($creditsOn): ?>
                    <p class="form-hint">Prvo <a href="?tab=krediti">dopuni kredit</a>, pa aktiviraj TOP isticanje za izabrani oglas. Trenutni saldo: <strong><?= formatCredits($userCredits) ?></strong>.</p>
                <?php else: ?>
                    <p class="form-hint">Izaberi oglas i paket promocije.</p>
                <?php endif; ?>

                <?php if ($topPackages): ?>
                    <div class="top-pkg-grid">
                        <?php foreach ($topPackages as $pkg): ?>
                            <div class="top-pkg-card">
                                <strong><?= h((string)$pkg['label']) ?></strong>
                                <span class="top-pkg-price"><?= $creditsOn ? formatCredits((int)$pkg['price']) : formatPrice((float)$pkg['price']) ?></span>
                                <span class="top-pkg-days"><?= (int)$pkg['days'] ?> dana na vrhu</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php
                $topEligible = array_values(array_filter($myAds, static fn($a) => empty($a['is_sold']) && (int)($a['is_active'] ?? 0) === 1));
                $minTopCost = $topPackages ? min(array_map(static fn($p) => (int)$p['price'], $topPackages)) : 0;
                $canAffordTop = !$creditsOn || $userCredits >= $minTopCost;
                ?>
                <?php if (!$topEligible): ?>
                    <div class="account-empty">
                        <p>Nemaš aktivan oglas za isticanje.</p>
                        <a class="btn-call" href="/ad_form.php" style="display:inline-block;width:auto;margin-top:10px;">Postavi oglas</a>
                    </div>
                <?php elseif ($creditsOn && !$canAffordTop): ?>
                    <div class="account-empty">
                        <p>Nemaš dovoljno kredita za najniži paket (<?= formatCredits($minTopCost) ?>). Trenutno stanje: <strong><?= formatCredits($userCredits) ?></strong>.</p>
                        <a class="btn-call" href="?tab=krediti" style="display:inline-block;width:auto;margin-top:10px;">Dopuni kredite</a>
                    </div>
                <?php else: ?>
                    <form method="POST" class="account-top-buy-form" onsubmit="return confirm('Potvrdi aktivaciju TOP isticanja kreditima?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="buy_top">
                        <div class="form-group">
                            <label for="top-ad-select">Koji oglas ističeš?</label>
                            <select id="top-ad-select" name="ad_id" required>
                                <?php foreach ($topEligible as $ad): ?>
                                    <option value="<?= (int)$ad['id'] ?>">
                                        <?= h((string)$ad['title']) ?> — <?= h(formatAdPrice($ad)) ?>
                                        <?= isAdTopActive($ad) ? ' (već TOP)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="top-pkg-select">Paket</label>
                            <select id="top-pkg-select" name="package_id" required>
                                <?php foreach ($topPackages as $pkg): ?>
                                    <?php $cost = (int)$pkg['price']; $canAfford = !$creditsOn || $userCredits >= $cost; ?>
                                    <option value="<?= h((string)$pkg['id']) ?>" <?= $canAfford ? '' : 'disabled' ?>>
                                        <?= h((string)$pkg['label']) ?> — <?= $creditsOn ? formatCredits($cost) : formatPrice((float)$cost) ?>
                                        <?= $canAfford ? '' : ' (nemaš dovoljno)' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn-call" type="submit" style="width:auto;min-width:200px;">Plati kreditima i istakni</button>
                    </form>
                <?php endif; ?>
            </section>

        <?php elseif ($tab === 'krediti' && $creditsOn): ?>
            <section class="form-card">
                <h2>💰 Dopuna kredita</h2>
                <div class="credit-balance-box">
                    <span>Trenutni saldo</span>
                    <strong><?= formatCredits($userCredits) ?></strong>
                </div>
                <p class="form-hint">Uplati na naš račun → pošalji zahtev → admin potvrdi uplatu → krediti se pojave. Kreditima plaćaš TOP isticanje oglasa.</p>

                <?php if (trim($creditPayInfo) !== ''): ?>
                    <pre class="top-payment-box" id="credit-pay-info"><?= h($creditPayInfo) ?></pre>
                    <button type="button" class="btn-sm" style="margin-bottom:12px;" data-copy-link data-copy-full="<?= h($creditPayInfo) ?>">Kopiraj podatke za uplatu</button>
                <?php endif; ?>

                <h3 style="margin:16px 0 10px;font-size:15px;">Dopuni saldo</h3>
                <form method="POST" class="credit-topup-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="request_credits">
                    <div class="credit-amount-chips">
                        <?php foreach ($creditAmounts as $amt): ?>
                            <label class="credit-amount-chip">
                                <input type="radio" name="amount" value="<?= (int)$amt ?>" <?= (int)$amt === 1000 ? 'checked' : '' ?> required>
                                <span><?= formatCredits((int)$amt) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <button class="btn-call" type="submit" style="width:auto;min-width:200px;margin-top:12px;">Pošalji zahtev za uplatu</button>
                </form>
            </section>

            <?php
            $depositStatusLabels = [
                'pending' => 'Na čekanju',
                'approved' => 'Odobreno',
                'rejected' => 'Odbijeno',
            ];
            $txTypeLabels = [
                'deposit' => 'Uplata kredita',
                'top' => 'TOP isticanje',
                'highlight' => 'Plavo isticanje',
                'renew' => 'Obnova oglasa',
                'obnova' => 'Obnova oglasa',
                'imei' => 'IMEI provera',
                'storefront' => 'Mini sajt',
                'admin' => 'Admin korekcija',
            ];
            ?>
            <?php if ($creditDeposits): ?>
                <section class="form-card">
                    <h2>Moji zahtevi</h2>
                    <div class="account-ad-list">
                        <?php foreach ($creditDeposits as $d): ?>
                            <?php $stKey = strtolower((string)($d['status'] ?? '')); ?>
                            <div class="account-ad-row">
                                <div class="account-ad-main">
                                    <strong><?= formatCredits((int)$d['amount']) ?></strong>
                                    <div class="account-ad-meta">
                                        <span>Poziv na broj: <strong>KR-<?= (int)$d['id'] ?></strong></span>
                                        <span><?= h($depositStatusLabels[$stKey] ?? (string)$d['status']) ?></span>
                                        <span><?= h(formatRelativeTime((string)$d['created_at'])) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($creditTx): ?>
                <section class="form-card">
                    <h2>Istorija</h2>
                    <div class="account-ad-list">
                        <?php foreach ($creditTx as $tx): ?>
                            <?php $txKey = strtolower((string)($tx['type'] ?? '')); ?>
                            <div class="account-ad-row">
                                <div class="account-ad-main">
                                    <strong style="color:<?= (int)$tx['amount'] >= 0 ? '#1a7a3a' : '#b42318' ?>">
                                        <?= (int)$tx['amount'] >= 0 ? '+' : '' ?><?= formatCredits((int)$tx['amount']) ?>
                                    </strong>
                                    <div class="account-ad-meta">
                                        <span><?= h($txTypeLabels[$txKey] ?? (string)$tx['type']) ?></span>
                                        <span><?= h((string)($tx['note'] ?? '')) ?></span>
                                        <span><?= h(formatRelativeTime((string)$tx['created_at'])) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

        <?php elseif ($tab === 'obavestenja'): ?>
            <section class="form-card my-ads-panel">
                <div class="my-ads-head">
                    <div class="my-ads-head-text">
                        <div class="my-ads-title-row">
                            <h2>Obaveštenja</h2>
                            <?php if ($unreadNotifs > 0): ?>
                                <span class="my-ads-count-pill is-unread-pill"><?= (int)$unreadNotifs ?> nepročitanih</span>
                            <?php endif; ?>
                        </div>
                        <p class="my-ads-sub">Poruke kupaca, pad cena omiljenih oglasa i sistemska obaveštenja.</p>
                    </div>
                    <div class="my-ads-head-actions">
                        <?php if ($unreadNotifs > 0): ?>
                            <form method="POST" class="inline-form">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="mark_notifications">
                                <button type="submit" class="my-ads-btn-new">✓ Označi sve pročitano</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($notifications): ?>
                            <form method="POST" class="inline-form" onsubmit="return confirm('Obrisati sva obaveštenja?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete_all_notifications">
                                <button type="submit" class="my-ad-act is-danger">Obriši sva</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!$notifications): ?>
                    <div class="account-empty"><p>Nemaš obaveštenja.</p></div>
                <?php else: ?>
                    <div class="notif-list my-notif-list">
                        <?php foreach ($notifications as $n): ?>
                            <?php
                            $nType = strtolower((string)($n['type'] ?? ''));
                            $nIcon = match (true) {
                                str_contains($nType, 'message') => '💬',
                                str_contains($nType, 'price') || str_contains($nType, 'credit') => '💰',
                                str_contains($nType, 'search') || str_contains($nType, 'ad') => '📱',
                                default => '🔔',
                            };
                            ?>
                            <div class="notif-item my-notif-item <?= empty($n['is_read']) ? 'is-unread' : '' ?>">
                                <div class="my-notif-icon" aria-hidden="true"><?= $nIcon ?></div>
                                <div class="my-notif-body">
                                    <div class="notif-item-head">
                                        <strong><?= h((string)$n['title']) ?></strong>
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <span class="my-notif-time"><?= h(formatRelativeTime((string)$n['created_at'])) ?></span>
                                            <form method="POST" class="inline-form">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete_notification">
                                                <input type="hidden" name="notification_id" value="<?= (int)$n['id'] ?>">
                                                <button type="submit" class="notif-delete-btn" title="Obriši">✕</button>
                                            </form>
                                        </div>
                                    </div>
                                    <p><?= h((string)$n['body']) ?></p>
                                    <?php if (!empty($n['link'])): ?>
                                        <a class="my-notif-link" href="<?= h((string)$n['link']) ?>">Otvori →</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

        <?php elseif ($tab === 'pretrage'): ?>
            <section class="form-card">
                <h2>Sačuvane pretrage</h2>
                <p class="form-hint">Sačuvaj filtere sa početne i uključi alert za nove oglase.</p>
                <?php if (!$savedSearches): ?>
                    <div class="account-empty"><p>Nemaš sačuvanih pretraga. Na početnoj izaberi filtere pa klikni „Sačuvaj pretragu”.</p></div>
                <?php else: ?>
                    <div class="account-ad-list">
                        <?php foreach ($savedSearches as $ss): ?>
                            <?php $q = buildFilterQuery($ss['filters'] ?? []); ?>
                            <div class="account-ad-row">
                                <div class="account-ad-main">
                                    <strong><?= h(savedSearchLabel($ss)) ?></strong>
                                    <div class="account-ad-meta">
                                        <span><?= !empty($ss['alert_enabled']) ? 'Alert uključen' : 'Bez alerta' ?></span>
                                        <span><?= h((string)($ss['created_at'] ?? '')) ?></span>
                                    </div>
                                </div>
                                <div class="account-ad-actions">
                                    <a class="btn-sm btn-sm-primary" href="/index.php<?= $q !== '' ? '?' . h($q) : '' ?>">Pokreni</a>
                                    <form method="POST" style="display:inline;">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle_search_alert">
                                        <input type="hidden" name="search_id" value="<?= (int)$ss['id'] ?>">
                                        <button class="btn-sm" type="submit"><?= !empty($ss['alert_enabled']) ? 'Isključi alert' : 'Uključi alert' ?></button>
                                    </form>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Obrisati pretragu?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete_search">
                                        <input type="hidden" name="search_id" value="<?= (int)$ss['id'] ?>">
                                        <button class="btn-sm btn-sm-danger" type="submit">Obriši</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

        <?php elseif ($tab === 'statistika'): ?>
            <section class="form-card">
                <h2>Statistika oglasa</h2>
                <p class="form-hint">Pregledi (bez duplikata 30 min), otkrivanja telefona i započete poruke. Period: poslednjih <?= (int)$sellerStats['days'] ?> dana u dnevnim bucketima.</p>
                <div class="account-stats" style="margin-bottom:16px;">
                    <div class="account-stat">
                        <span class="account-stat-value"><?= (int)$sellerStats['totals']['views'] ?></span>
                        <span class="account-stat-label">Pregledi (ukupno)</span>
                    </div>
                    <div class="account-stat">
                        <span class="account-stat-value"><?= (int)$sellerStats['totals']['phone_reveals'] ?></span>
                        <span class="account-stat-label">Otkrivanja telefona</span>
                    </div>
                    <div class="account-stat">
                        <span class="account-stat-value"><?= (int)$sellerStats['totals']['messages_started'] ?></span>
                        <span class="account-stat-label">Započete poruke</span>
                    </div>
                </div>
                <?php if (!$sellerStats['ads']): ?>
                    <div class="account-empty"><p>Nemaš oglase za statistiku.</p></div>
                <?php else: ?>
                    <div class="account-ad-list">
                        <?php foreach ($sellerStats['ads'] as $row): ?>
                            <?php $ad = $row['ad']; ?>
                            <div class="account-ad-row">
                                <div class="account-ad-main">
                                    <strong><a href="<?= h(adUrl($ad)) ?>"><?= h((string)$ad['title']) ?></a></strong>
                                    <div class="account-ad-meta">
                                        <span>👁 <?= (int)$row['views'] ?> (<?= (int)$row['period_views'] ?> / <?= (int)$sellerStats['days'] ?>d)</span>
                                        <span>☎ <?= (int)$row['phone_reveals'] ?> (<?= (int)$row['period_phone_reveals'] ?>)</span>
                                        <span>💬 <?= (int)$row['messages_started'] ?> (<?= (int)$row['period_messages'] ?>)</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

        <?php elseif ($tab === 'mini_sajt' && $storefrontOn): ?>
            <?php
            $isBusiness = userAccountType($profile) === 'business';
            $isBizVerified = isBusinessVerified($profile);
            $hoursWeekly = storefrontWeeklyHoursForUser($profile);
            $dayLabels = storefrontWeeklyDayLabels();
            $servicesText = storefrontLinesFromPairs((array)($profile['shop_page_services'] ?? []));
            $faqText = storefrontLinesFromPairs((array)($profile['shop_page_faq'] ?? []));
            $gallery = array_values(array_filter((array)($profile['shop_page_gallery'] ?? []), static fn($v) => is_string($v) && $v !== ''));
            ?>
            <section class="form-card">
                <h2>Mini web stranica radnje</h2>
                <p class="form-hint">Posebna stranica za firmu (PIB), sa podacima o trgovcu, kontaktom, radnim vremenom i uslugama.</p>

                <?php if (!$isBusiness): ?>
                    <div class="account-empty">
                        <p>Mini stranica je dostupna samo za firmu. U profilu postavi tip naloga na <strong>Firma</strong>.</p>
                        <a class="btn-sm btn-sm-primary" href="?tab=profil">Idi na profil</a>
                    </div>
                <?php elseif (!$isBizVerified): ?>
                    <div class="account-empty">
                        <p>Za mini stranicu moraš imati verifikovanu firmu (PIB + admin potvrda).</p>
                        <a class="btn-sm btn-sm-primary" href="?tab=profil">Dopuni podatke firme</a>
                    </div>
                <?php elseif (!$storefrontActive): ?>
                    <div class="account-top-banner">
                        <div class="account-top-banner-text">
                            <h2>Otključaj mini sajt</h2>
                            <p>Cena: <strong><?= formatCredits($storefrontPrice) ?></strong> za <strong><?= (int)$storefrontDays ?> dana</strong>. Saldo: <strong><?= formatCredits($userCredits) ?></strong>.</p>
                            <p class="form-hint">Posle kupovine dobijaš posebnu stranicu kao mini prezentaciju radnje.</p>
                            <?php if (!$creditsOn): ?>
                                <p class="form-hint" style="color:#b42318;">Napomena: sistem kredita je globalno isključen u admin podešavanjima.</p>
                            <?php endif; ?>
                        </div>
                        <form method="POST" onsubmit="return confirm('Aktivirati mini sajt za <?= formatCredits($storefrontPrice) ?>?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="buy_shop_page">
                            <button class="btn-call" type="submit" style="width:auto;min-width:220px;">
                                Aktiviraj mini sajt
                            </button>
                        </form>
                    </div>
                    <?php if (!$creditsOn || $userCredits < $storefrontPrice): ?>
                        <p class="form-hint" style="margin-top:10px;color:#b42318;">Nemaš dovoljno kredita za aktivaciju. <a href="?tab=krediti">Dopuni saldo</a>.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="profile-status profile-status-approved">
                        <strong>Mini sajt je aktivan</strong>
                        <span>Važi do <?= h($storefrontUntilLabel !== '' ? $storefrontUntilLabel : '—') ?> · <a href="<?= h($storefrontPublicUrl) ?>" target="_blank" rel="noopener">Otvori javnu stranicu</a></span>
                    </div>

                    <form method="POST" enctype="multipart/form-data" class="account-profile-form" style="margin-top:14px;">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="save_shop_page">
                        <div class="form-group">
                            <label>Header / cover slika</label>
                            <?php if (!empty($profile['shop_page_cover'])): ?>
                                <div class="storefront-cover-preview">
                                    <img src="<?= h((string)$profile['shop_page_cover']) ?>" alt="Cover">
                                </div>
                                <label class="profile-check" style="margin-top:8px;">
                                    <input type="checkbox" name="shop_page_cover_remove" value="1">
                                    <span>Ukloni trenutnu cover sliku</span>
                                </label>
                            <?php endif; ?>
                            <input type="file" name="shop_page_cover" accept="image/jpeg,image/png,image/webp,image/gif">
                            <p class="form-hint">Preporuka: 1600×500 (wide banner).</p>
                        </div>
                        <div class="form-group">
                            <label>Pun naziv trgovca</label>
                            <input type="text" name="shop_page_legal_name" value="<?= h((string)($profile['shop_page_legal_name'] ?? '')) ?>" placeholder="npr. MOBIFIX NP DOO">
                        </div>
                        <div class="form-group">
                            <label>Matični broj</label>
                            <input type="text" name="shop_page_registration_no" value="<?= h((string)($profile['shop_page_registration_no'] ?? '')) ?>" placeholder="npr. 12345678">
                        </div>
                        <div class="form-group">
                            <label>Naslov stranice</label>
                            <input type="text" name="shop_page_title" value="<?= h((string)($profile['shop_page_title'] ?? '')) ?>" placeholder="npr. MobilServis Demo · Servis i prodaja telefona">
                        </div>
                        <div class="form-group">
                            <label>Podnaslov</label>
                            <input type="text" name="shop_page_tagline" value="<?= h((string)($profile['shop_page_tagline'] ?? '')) ?>" placeholder="Brza dijagnostika, originalni delovi, garancija">
                        </div>
                        <div class="form-group">
                            <label>Adresa sedišta</label>
                            <input type="text" name="shop_page_address" value="<?= h((string)($profile['shop_page_address'] ?? '')) ?>" placeholder="Ulica i broj, grad, poštanski broj">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Website</label>
                                <input type="url" name="shop_page_website" value="<?= h((string)($profile['shop_page_website'] ?? '')) ?>" placeholder="https://tvojsajt.rs">
                            </div>
                            <div class="form-group">
                                <label>WhatsApp broj</label>
                                <input type="text" name="shop_page_contact_whatsapp" value="<?= h((string)($profile['shop_page_contact_whatsapp'] ?? '')) ?>" placeholder="+3816xxxxxxxx">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Radno vreme</label>
                            <textarea name="shop_page_work_hours" rows="3" placeholder="Pon–Pet 09–17&#10;Sub 09–14&#10;Nedelja neradna"><?= h((string)($profile['shop_page_work_hours'] ?? '')) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Radno vreme po danima (za automatski status “Otvoreno sada”)</label>
                            <div class="storefront-hours-grid">
                                <?php foreach ($dayLabels as $dayKey => $dayLabel): ?>
                                    <?php $day = $hoursWeekly[$dayKey] ?? ['closed' => false, 'open' => '09:00', 'close' => '17:00']; ?>
                                    <div class="storefront-hours-row">
                                        <strong><?= h($dayLabel) ?></strong>
                                        <label><input type="checkbox" name="shop_page_day_closed_<?= h($dayKey) ?>" value="1" <?= !empty($day['closed']) ? 'checked' : '' ?>> Neradno</label>
                                        <input type="time" name="shop_page_day_open_<?= h($dayKey) ?>" value="<?= h((string)$day['open']) ?>">
                                        <input type="time" name="shop_page_day_close_<?= h($dayKey) ?>" value="<?= h((string)$day['close']) ?>">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Kontakt email</label>
                            <input type="email" name="shop_page_contact_email" value="<?= h((string)($profile['shop_page_contact_email'] ?? '')) ?>" placeholder="podrska@tvojadomena.rs">
                        </div>
                        <div class="form-group">
                            <label>Uslovi plaćanja</label>
                            <div class="account-check-grid">
                                <?php foreach (storefrontPaymentMethodsOptions() as $pmKey => $pmLabel): ?>
                                    <?php $checked = in_array($pmKey, (array)($profile['shop_page_payment_methods'] ?? []), true); ?>
                                    <label class="profile-check">
                                        <input type="checkbox" name="shop_page_payment_methods[]" value="<?= h($pmKey) ?>" <?= $checked ? 'checked' : '' ?>>
                                        <span><?= h($pmLabel) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Opis / usluge</label>
                            <textarea name="shop_page_description" rows="8" placeholder="Opiši usluge, prednosti, šta tačno nudite..."><?= h((string)($profile['shop_page_description'] ?? '')) ?></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Instagram URL</label>
                                <input type="url" name="shop_page_instagram" value="<?= h((string)($profile['shop_page_instagram'] ?? '')) ?>" placeholder="https://instagram.com/tvojprofil">
                            </div>
                            <div class="form-group">
                                <label>Facebook URL</label>
                                <input type="url" name="shop_page_facebook" value="<?= h((string)($profile['shop_page_facebook'] ?? '')) ?>" placeholder="https://facebook.com/tvojprofil">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>TikTok URL</label>
                            <input type="url" name="shop_page_tiktok" value="<?= h((string)($profile['shop_page_tiktok'] ?? '')) ?>" placeholder="https://tiktok.com/@tvojprofil">
                        </div>
                        <div class="form-group">
                            <label>Istaknute usluge i cene (po liniji: Usluga | Cena)</label>
                            <textarea name="shop_page_services_text" rows="5" placeholder="Zamena ekrana iPhone 14 | od 6.000 din&#10;Zamena baterije Samsung S23 | od 4.000 din"><?= h($servicesText) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>FAQ (po liniji: Pitanje | Odgovor)</label>
                            <textarea name="shop_page_faq_text" rows="5" placeholder="Da li dajete garanciju? | Da, 6 meseci na ugrađene delove"><?= h($faqText) ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Portfolio / galerija radova (max 8)</label>
                            <?php if ($gallery): ?>
                                <div class="storefront-gallery-edit">
                                    <?php foreach ($gallery as $img): ?>
                                        <label class="storefront-gallery-item">
                                            <img src="<?= h($img) ?>" alt="">
                                            <span><input type="checkbox" name="shop_page_gallery_keep[]" value="<?= h($img) ?>" checked> Zadrži</span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="shop_page_gallery[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                            <label class="profile-check" style="margin-top:8px;">
                                <input type="checkbox" name="shop_page_gallery_clear" value="1">
                                <span>Obriši celu galeriju</span>
                            </label>
                        </div>
                        <button class="btn-call" type="submit" style="width:auto;min-width:220px;">Sačuvaj mini sajt</button>
                    </form>
                <?php endif; ?>
            </section>

        <?php elseif ($tab === 'podesavanja'): ?>
            <?php
            $emailOk = isEmailVerified($profile);
            $hasEmail = trim((string)($profile['email'] ?? '')) !== '';
            ?>
            <section class="form-card account-profile-card">
                <div class="profile-head">
                    <div>
                        <h2>Podešavanja obaveštenja</h2>
                        <p class="profile-head-sub">Uključi ili isključi gde želiš da stižu obaveštenja.</p>
                    </div>
                </div>

                <form method="POST" class="account-profile-form">
                    <?= csrfField() ?>

                    <div class="profile-section">
                        <h3 class="profile-section-title">Email</h3>
                        <p class="form-hint">Email adresa se menja u tabu Profil.</p>
                        <div class="profile-status <?= $hasEmail && $emailOk ? 'profile-status-approved' : 'profile-status-idle' ?>" style="margin-top:8px;">
                            <strong><?= $hasEmail ? h((string)$profile['email']) : 'Email nije unet' ?></strong>
                            <span>
                                <?php if (!$hasEmail): ?>
                                    Unesi email u profilu da aktiviraš email obaveštenja.
                                <?php elseif ($emailOk): ?>
                                    Email je potvrđen.
                                <?php else: ?>
                                    Email nije potvrđen.
                                <?php endif; ?>
                            </span>
                        </div>
                        <?php if ($hasEmail && !$emailOk): ?>
                            <div style="margin-top:8px;">
                                <button class="btn-sm btn-sm-primary" type="submit" name="action" value="verify_email">Pošalji link za potvrdu emaila</button>
                            </div>
                        <?php endif; ?>
                        <label class="profile-check" style="margin-top:10px;">
                            <input type="checkbox" name="notify_email" value="1" <?= !isset($profile['notify_email']) || !empty($profile['notify_email']) ? 'checked' : '' ?> <?= $hasEmail ? '' : 'disabled' ?>>
                            <span>Email obaveštenja (poruke, alerti, istek oglasa)</span>
                        </label>
                    </div>

                    <?php if ($telegramOn): ?>
                        <div class="profile-section">
                            <h3 class="profile-section-title">Telegram</h3>
                            <div class="profile-status <?= $telegramLinked ? 'profile-status-approved' : 'profile-status-idle' ?>" style="margin-top:8px;">
                                <?php if ($telegramLinked): ?>
                                    <strong>Telegram povezan<?= $telegramUsername !== '' ? ' (@' . h($telegramUsername) . ')' : '' ?></strong>
                                    <span>Chat ID: <?= h($telegramChatId) ?></span>
                                <?php else: ?>
                                    <strong>Telegram nije povezan</strong>
                                    <span style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                        <span>Poveži nalog jednim klikom.</span>
                                        <button class="btn-sm btn-sm-primary" type="submit" name="action" value="telegram_link">Poveži Telegram</button>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($telegramCodeActive): ?>
                                <div class="form-hint" style="margin-top:8px;">
                                    Start link važi do <?= h(date('d.m.Y. H:i', $telegramLinkExpTs ?: time())) ?>.
                                    <?php if ($telegramConnectLink !== ''): ?>
                                        <a href="<?= h($telegramConnectLink) ?>" target="_blank" rel="noopener">Otvori bot direktno</a>
                                    <?php elseif ($telegramBotLink !== ''): ?>
                                        <a href="<?= h($telegramBotLink) ?>" target="_blank" rel="noopener">Otvori bot</a>
                                    <?php endif; ?>
                                </div>
                                <div class="form-hint" style="margin-top:4px;">Ako Telegram ne prosledi start parametar, pošalji botu kod: <strong><?= h($telegramLinkCode) ?></strong>.</div>
                            <?php endif; ?>

                            <label class="profile-check" style="margin-top:10px;">
                                <input type="checkbox" name="notify_telegram" value="1" <?= !empty($profile['notify_telegram']) ? 'checked' : '' ?> <?= $telegramLinked ? '' : 'disabled' ?>>
                                <span>Telegram obaveštenja (uključeno/isključeno)</span>
                            </label>
                            <div class="account-check-grid" style="margin-top:8px;">
                                <label class="profile-check">
                                    <input type="checkbox" name="notify_telegram_messages" value="1" <?= !array_key_exists('notify_telegram_messages', $profile) || !empty($profile['notify_telegram_messages']) ? 'checked' : '' ?> <?= $telegramLinked ? '' : 'disabled' ?>>
                                    <span>Nove poruke</span>
                                </label>
                                <label class="profile-check">
                                    <input type="checkbox" name="notify_telegram_alerts" value="1" <?= !array_key_exists('notify_telegram_alerts', $profile) || !empty($profile['notify_telegram_alerts']) ? 'checked' : '' ?> <?= $telegramLinked ? '' : 'disabled' ?>>
                                    <span>Alerti (istek oglasa, sačuvane pretrage)</span>
                                </label>
                                <label class="profile-check">
                                    <input type="checkbox" name="notify_telegram_system" value="1" <?= !array_key_exists('notify_telegram_system', $profile) || !empty($profile['notify_telegram_system']) ? 'checked' : '' ?> <?= $telegramLinked ? '' : 'disabled' ?>>
                                    <span>Sistemske notifikacije</span>
                                </label>
                            </div>

                            <?php if ($telegramLinked): ?>
                                <div class="profile-side-actions" style="margin-top:12px;">
                                    <div class="profile-action-row">
                                        <button class="btn-sm btn-sm-primary" type="submit" name="action" value="telegram_test">Pošalji test poruku</button>
                                    </div>
                                    <div class="profile-action-row">
                                        <button class="btn-sm btn-sm-danger" type="submit" name="action" value="telegram_unlink" onclick="return confirm('Odvezati Telegram nalog?');">Odveži Telegram</button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="profile-section">
                        <h3 class="profile-section-title">Android app (push)</h3>
                        <p class="form-hint" style="margin-top:6px;">
                            Kad koristiš KupiTelefon app i uloguješ se, telefon se automatski prijavi za push.
                            Nova poruka stiže kao notifikacija i kad je app zatvorena.
                        </p>
                        <?php
                        $pushTokenCount = function_exists('getPushTokensForUser') ? count(getPushTokensForUser($userId)) : 0;
                        $pushServerOn = function_exists('pushEnabled') && pushEnabled();
                        ?>
                        <div class="profile-status <?= $pushTokenCount > 0 ? 'profile-status-approved' : 'profile-status-idle' ?>" style="margin-top:8px;">
                            <?php if ($pushTokenCount > 0): ?>
                                <strong>App povezana</strong>
                                <span><?= (int)$pushTokenCount ?> uređaj(a) registrovano<?= $pushServerOn ? '' : ' (push servis se trenutno priprema)' ?></span>
                            <?php else: ?>
                                <strong>App nije povezana</strong>
                                <span>Otvori sajt u KupiTelefon Android app-u i uloguj se.</span>
                            <?php endif; ?>
                        </div>
                        <label class="profile-check" style="margin-top:10px;">
                            <input type="checkbox" name="notify_push" value="1" <?= !array_key_exists('notify_push', $profile) || !empty($profile['notify_push']) ? 'checked' : '' ?>>
                            <span>Push notifikacije na telefon (nove poruke i obaveštenja)</span>
                        </label>

                        <h3 class="profile-section-title" style="margin-top:22px;">Web aplikacija (PWA)</h3>
                        <p class="form-hint" style="margin-top:6px;">
                            Dodaj KupiTelefon na početni ekran telefona — otvara se kao app (bez browser trake).
                        </p>
                        <ul class="form-hint" style="margin:8px 0 0;padding-left:18px;line-height:1.5;">
                            <li><strong>Android (Chrome):</strong> meni ⋮ → „Instaliraj aplikaciju“ / „Dodaj na početni ekran“.</li>
                            <li><strong>iPhone (Safari):</strong> Share → „Dodaj na početni ekran“.</li>
                        </ul>
                    </div>

                    <div class="profile-actions">
                        <button class="btn-call" type="submit" name="action" value="save_notification_channels">Sačuvaj podešavanja kanala</button>
                    </div>
                </form>
            </section>

            <section class="form-card profile-card" id="bezbednost" style="margin-top:14px;">
                <div class="profile-head">
                    <div>
                        <h2>Bezbednost — promena lozinke</h2>
                        <p class="form-hint" style="margin-top:4px;">Promeni lozinku bez odjavljivanja sa naloga.</p>
                    </div>
                </div>
                <form method="POST" class="profile-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label for="nalog-current-password">Trenutna lozinka</label>
                        <div class="password-field">
                            <input id="nalog-current-password" type="password" name="current_password" required autocomplete="current-password">
                            <button type="button" class="password-toggle-btn" data-toggle-password="nalog-current-password" aria-label="Prikaži lozinku" aria-pressed="false">Prikaži</button>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nalog-new-password">Nova lozinka</label>
                            <div class="password-field">
                                <input id="nalog-new-password" type="password" name="new_password" required minlength="6" autocomplete="new-password">
                                <button type="button" class="password-toggle-btn" data-toggle-password="nalog-new-password" aria-label="Prikaži lozinku" aria-pressed="false">Prikaži</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="nalog-new-password-confirm">Ponovi novu lozinku</label>
                            <div class="password-field">
                                <input id="nalog-new-password-confirm" type="password" name="new_password_confirm" required minlength="6" autocomplete="new-password">
                                <button type="button" class="password-toggle-btn" data-toggle-password="nalog-new-password-confirm" aria-label="Prikaži lozinku" aria-pressed="false">Prikaži</button>
                            </div>
                        </div>
                    </div>
                    <div class="profile-actions">
                        <button class="btn-call" type="submit" style="width:auto;min-width:200px;">Promeni lozinku</button>
                    </div>
                </form>
            </section>

        <?php elseif ($tab === 'profil'): ?>
            <?php
            $bizStatus = userBusinessStatus($profile);
            $accountType = userAccountType($profile);
            $bizKind = userBusinessKind($profile);
            $phoneOk = isPhoneVerified($profile);
            $emailOk = isEmailVerified($profile);
            $hasEmail = trim((string)($profile['email'] ?? '')) !== '';
            $canRequestBusiness = $accountType === 'business' && !in_array($bizStatus, ['approved', 'pending'], true);
            ?>
            <section class="form-card account-profile-card">
                <div class="profile-head">
                    <div>
                        <h2>Podaci profila</h2>
                        <p class="profile-head-sub">Osnovni podaci, firma i kontakt za oglase.</p>
                    </div>
                    <?php if (isBusinessVerified($profile) || isVerifiedSeller($profile)): ?>
                        <div class="profile-head-badges"><?= renderSellerBadges($profile) ?></div>
                    <?php endif; ?>
                </div>

                <?php if ($accountType === 'business'): ?>
                    <div class="profile-status profile-status-<?= h($bizStatus === 'none' ? 'idle' : $bizStatus) ?>">
                        <?php if ($bizStatus === 'approved'): ?>
                            <strong>Firma potvrđena</strong>
                            <span>Bedž <?= h(businessKindLabel($bizKind)) ?> je aktivan na oglasima i izlogu.</span>
                        <?php elseif ($bizStatus === 'pending'): ?>
                            <strong>Čeka admin potvrdu</strong>
                            <span>Zahtev je poslat. Kad admin potvrdi, bedž će se pojaviti automatski.</span>
                        <?php elseif ($bizStatus === 'rejected'): ?>
                            <strong>Zahtev odbijen</strong>
                            <span><?= h((string)($profile['business_reject_reason'] ?? 'Ispravi podatke i pošalji ponovo.')) ?></span>
                        <?php else: ?>
                            <strong>Firma još nije poslata na potvrdu</strong>
                            <span>Popuni naziv, vrstu i PIB, sačuvaj, pa pošalji zahtev ispod.</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="account-profile-form" id="account-profile-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="profile">

                    <div class="profile-section">
                        <h3 class="profile-section-title">Osnovno</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Ime i prezime</label>
                                <input type="text" name="full_name" value="<?= h((string)$profile['full_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Korisničko ime (prijava)</label>
                                <input type="text" value="<?= h((string)$profile['username']) ?>" disabled>
                                <p class="form-hint">Privatno — služi samo za login, drugi ga ne vide.</p>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>URL izloga</label>
                            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                <span style="color:var(--text-muted);font-size:13px;">kupitelefon.rs/izlog/</span>
                                <input type="text" name="shop_slug" value="<?= h(userShopSlug($profile)) ?>" required minlength="3" maxlength="40" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="moj-izlog" style="flex:1;min-width:160px;" autocomplete="off">
                            </div>
                            <p class="form-hint">Samo mala slova, brojevi i crtica. Ovo je javni link tvog izloga.</p>
                        </div>
                        <div class="form-group">
                            <label>Tip naloga</label>
                            <select name="account_type" id="account-type-select">
                                <option value="private" <?= $accountType === 'private' ? 'selected' : '' ?>>Fizičko lice</option>
                                <option value="business" <?= $accountType === 'business' ? 'selected' : '' ?>>Firma</option>
                            </select>
                        </div>
                    </div>

                    <div class="profile-section" data-business-block <?= $accountType === 'business' ? '' : 'hidden' ?>>
                        <h3 class="profile-section-title">Firma / izlog</h3>
                        <p class="profile-section-desc">Ovi podaci idu na javni izlog. Bedž firme dobijaš tek posle admin potvrde.</p>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Vrsta firme</label>
                                <select name="business_kind">
                                    <option value="">Izaberi…</option>
                                    <option value="service" <?= $bizKind === 'service' ? 'selected' : '' ?>>Servis</option>
                                    <option value="shop" <?= $bizKind === 'shop' ? 'selected' : '' ?>>Mobile Shop</option>
                                    <option value="both" <?= $bizKind === 'both' ? 'selected' : '' ?>>Servis & Mobile Shop</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>PIB</label>
                                <input type="text" name="pib" inputmode="numeric" maxlength="9" pattern="[0-9]{9}" value="<?= h((string)($profile['pib'] ?? '')) ?>" placeholder="123456789" autocomplete="off">
                                <p class="form-hint">Tačno 9 cifara.</p>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Naziv firme / izloga</label>
                            <input type="text" name="shop_name" value="<?= h((string)($profile['shop_name'] ?? '')) ?>" placeholder="npr. MobilServis XYZ">
                        </div>
                        <div class="form-group">
                            <label>Kratki opis</label>
                            <textarea name="shop_bio" rows="3" placeholder="Šta radiš, gde si, radno vreme..."><?= h((string)($profile['shop_bio'] ?? '')) ?></textarea>
                        </div>
                        <?php if ($accountType === 'business' && !$canShopLogo): ?>
                            <p class="form-hint">Logo izloga biće dostupan posle potvrde firme (verified bedž).</p>
                        <?php endif; ?>
                    </div>

                    <div class="profile-section" data-private-shop <?= $accountType === 'business' ? 'hidden' : '' ?>>
                        <h3 class="profile-section-title">Izlog (nije obavezno)</h3>
                        <div class="form-group">
                            <label>Naziv izloga</label>
                            <input type="text" name="shop_name_private" value="<?= h((string)($profile['shop_name'] ?? '')) ?>" placeholder="npr. tvoje ime ili nick za izlog" <?= $accountType === 'business' ? 'disabled' : '' ?>>
                        </div>
                        <div class="form-group">
                            <label>Kratki opis</label>
                            <textarea name="shop_bio_private" rows="3" placeholder="Šta prodaješ..." <?= $accountType === 'business' ? 'disabled' : '' ?>><?= h((string)($profile['shop_bio'] ?? '')) ?></textarea>
                        </div>
                    </div>

                    <?php if ($canShopLogo): ?>
                        <div class="profile-section" id="shop-logo">
                            <h3 class="profile-section-title">Logo firme</h3>
                            <p class="profile-section-desc">Prikazuje se na izlogu i oglasima umesto inicijala.</p>
                            <div class="form-group shop-logo-field">
                                <div class="shop-logo-upload">
                                    <?= renderShopAvatarHtml($profile, $initials, 'shop-avatar shop-logo-preview') ?>
                                    <div class="shop-logo-controls">
                                        <input type="file" name="shop_logo" accept="image/jpeg,image/png,image/webp,image/gif" aria-label="Izaberi logo">
                                        <?php if ($shopLogoUrl !== ''): ?>
                                            <label class="shop-logo-remove">
                                                <input type="checkbox" name="shop_logo_remove" value="1">
                                                Ukloni logo
                                            </label>
                                        <?php endif; ?>
                                        <p class="form-hint">Kvadratna slika (PNG/JPG/WebP), do 4 MB.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="profile-section">
                        <h3 class="profile-section-title">Kontakt</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Telefon</label>
                                <input type="text" name="phone" value="<?= h((string)($profile['phone'] ?? '')) ?>" placeholder="06x xxx xxxx" required>
                                <p class="form-hint">
                                    <?php if ($phoneOk): ?>
                                        <span class="status-ok">Potvrđen</span>
                                    <?php else: ?>
                                        <span class="status-warn">Nije potvrđen</span> — potvrdi SMS-om ispod.
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="form-group">
                                <label>Grad za oglase</label>
                                <select name="location">
                                    <option value="">Izaberi grad</option>
                                    <?php foreach (($site['cities'] ?? []) as $city): ?>
                                        <option value="<?= h($city) ?>" <?= (string)($profile['location'] ?? '') === $city ? 'selected' : '' ?>><?= h($city) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="<?= h((string)($profile['email'] ?? '')) ?>" placeholder="ime@email.com">
                            <?php if ($hasEmail): ?>
                                <p class="form-hint">
                                    <?php if ($emailOk): ?>
                                        <span class="status-ok">Potvrđen</span>
                                    <?php else: ?>
                                        <span class="status-warn">Nije potvrđen</span>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="profile-actions">
                        <button class="btn-call" type="submit">Sačuvaj izmene</button>
                    </div>
                </form>

                <?php if ($canShopCategories): ?>
                    <div class="shop-cat-manage" id="shop-categories">
                        <h3 class="profile-section-title">Kategorije izloga</h3>
                        <p class="profile-section-desc">Organizuj oglase u sopstvene kategorije (npr. iPhone, Samsung, Kućišta). Prikazuju se na <a href="<?= h($shopLink) ?>">tvom izlogu</a>.</p>
                        <?php if ($shopCategories): ?>
                            <div class="shop-cat-list">
                                <?php foreach ($shopCategories as $cat): ?>
                                    <div class="shop-cat-row">
                                        <form method="POST">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="shop_category_rename">
                                            <input type="hidden" name="category_id" value="<?= h($cat['id']) ?>">
                                            <input type="text" name="name" value="<?= h($cat['name']) ?>" maxlength="40" required>
                                            <button class="btn-sm btn-sm-primary" type="submit">Sačuvaj</button>
                                        </form>
                                        <form method="POST">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="shop_category_move">
                                            <input type="hidden" name="category_id" value="<?= h($cat['id']) ?>">
                                            <input type="hidden" name="direction" value="-1">
                                            <button class="btn-sm" type="submit" title="Gore">↑</button>
                                        </form>
                                        <form method="POST">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="shop_category_move">
                                            <input type="hidden" name="category_id" value="<?= h($cat['id']) ?>">
                                            <input type="hidden" name="direction" value="1">
                                            <button class="btn-sm" type="submit" title="Dole">↓</button>
                                        </form>
                                        <form method="POST" onsubmit="return confirm('Obrisati kategoriju? Oglasi ostaju, samo bez kategorije.');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="shop_category_delete">
                                            <input type="hidden" name="category_id" value="<?= h($cat['id']) ?>">
                                            <button class="btn-sm" type="submit">Obriši</button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="form-hint">Još nemaš kategorije — dodaj prvu ispod.</p>
                        <?php endif; ?>
                        <?php if (count($shopCategories) < shopCategoriesMax()): ?>
                            <form method="POST" class="shop-cat-add">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="shop_category_add">
                                <input type="text" name="name" maxlength="40" minlength="2" required placeholder="Nova kategorija (npr. iPhone)">
                                <button class="btn-sm btn-sm-primary" type="submit">Dodaj kategoriju</button>
                            </form>
                        <?php else: ?>
                            <p class="form-hint">Dostignut je limit od <?= shopCategoriesMax() ?> kategorija.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="profile-side-actions">
                    <?php if ($canRequestBusiness): ?>
                        <form method="POST" class="profile-action-row">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="request_business">
                            <button class="btn-sm btn-sm-primary" type="submit">Pošalji zahtev za bedž firme</button>
                            <span class="form-hint">Prvo klikni „Sačuvaj izmene“ iznad, pa pošalji zahtev.</span>
                        </form>
                    <?php endif; ?>
                    <?php if (!$phoneOk && normalizePhoneRs((string)($profile['phone'] ?? '')) !== null): ?>
                        <form method="POST" class="profile-action-row">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="verify_phone">
                            <button class="btn-sm btn-sm-primary" type="submit">Pošalji SMS kod za telefon</button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
            <script>
            (function () {
              var typeSel = document.getElementById('account-type-select');
              var form = document.getElementById('account-profile-form');
              if (!typeSel || !form) return;

              function sync() {
                var biz = typeSel.value === 'business';
                form.querySelectorAll('[data-business-block]').forEach(function (el) {
                  el.hidden = !biz;
                  el.querySelectorAll('input, select, textarea').forEach(function (field) {
                    field.disabled = !biz;
                  });
                });
                form.querySelectorAll('[data-private-shop]').forEach(function (el) {
                  el.hidden = biz;
                  el.querySelectorAll('input, select, textarea').forEach(function (field) {
                    field.disabled = biz;
                  });
                });
              }

              typeSel.addEventListener('change', sync);
              sync();
            })();
            </script>
        <?php endif; ?>
    </main>
</div>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
