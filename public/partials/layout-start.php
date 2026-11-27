<?php
/** @var string $pageTitle */
/** @var string $activePage */
/** @var string $bodyClass */
/** @var bool $minimalHeader */
/** @var bool $showSearch */

$user = currentUser();
$flash = getFlash();
$site = siteSettings();
$pageTitle = $pageTitle ?? ($site['site_name'] ?? 'KupiTelefon');
$activePage = $activePage ?? 'oglasi';
$bodyClass = trim($bodyClass ?? '');
$minimalHeader = $minimalHeader ?? false;
$showSearch = $showSearch ?? true;
$searchValue = $searchValue ?? '';
$pageDescription = $pageDescription ?? (siteTagline() . ' — ' . (string)($site['site_name'] ?? 'KupiTelefon'));
$robotsMeta = isset($robotsMeta) ? trim((string)$robotsMeta) : '';
$pageImage = $pageImage ?? '';
if ($pageImage === '') {
    $pageImage = absoluteUrl('/assets/img/og-default.png');
}
$ogImageType = $ogImageType ?? (str_ends_with(strtolower(parse_url($pageImage, PHP_URL_PATH) ?: ''), '.png') ? 'image/png' : 'image/jpeg');
$ogImageWidth = isset($ogImageWidth) ? (int)$ogImageWidth : 1200;
$ogImageHeight = isset($ogImageHeight) ? (int)$ogImageHeight : 630;
$canonicalUrl = $canonicalUrl ?? absoluteUrl(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$unreadMessages = ($user && !empty($site['enable_messages'])) ? getUnreadMessageCount((int)$user['id']) : 0;
$unreadNotifications = $user ? getUnreadNotificationCount((int)$user['id']) : 0;
?>
<?php sendPublicCacheHeaders(); ?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#247238">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="KupiTelefon">
    <?= csrfMetaTag() ?>
    <title><?= h($pageTitle) ?></title>
    <meta name="description" content="<?= h($pageDescription) ?>">
    <?php if ($robotsMeta !== ''): ?><meta name="robots" content="<?= h($robotsMeta) ?>"><?php endif; ?>
    <link rel="canonical" href="<?= h($canonicalUrl) ?>">
    <link rel="manifest" href="/manifest.webmanifest">
    <meta property="og:type" content="<?= h($ogType ?? 'website') ?>">
    <meta property="og:title" content="<?= h($pageTitle) ?>">
    <meta property="og:description" content="<?= h($pageDescription) ?>">
    <meta property="og:url" content="<?= h($canonicalUrl) ?>">
    <meta property="og:site_name" content="<?= h((string)($site['site_name'] ?? 'KupiTelefon')) ?>">
    <meta property="og:locale" content="sr_RS">
    <meta property="og:image" content="<?= h($pageImage) ?>">
    <meta property="og:image:secure_url" content="<?= h($pageImage) ?>">
    <meta property="og:image:type" content="<?= h($ogImageType) ?>">
    <meta property="og:image:width" content="<?= $ogImageWidth ?>">
    <meta property="og:image:height" content="<?= $ogImageHeight ?>">
    <meta property="og:image:alt" content="<?= h($pageTitle) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="<?= h($pageImage) ?>">
    <meta name="twitter:title" content="<?= h($pageTitle) ?>">
    <meta name="twitter:description" content="<?= h($pageDescription) ?>">
    <link rel="stylesheet" href="<?= h(assetUrl('/assets/css/style.css')) ?>">
    <link rel="icon" type="image/png" href="/assets/img/favicon.png">
    <link rel="apple-touch-icon" href="/assets/img/pwa-192.png">
    <?php if (!empty($preloadImage)): ?>
        <link rel="preload" as="image" href="<?= h((string)$preloadImage) ?>" fetchpriority="high">
    <?php endif; ?>
    <?php if (!empty($jsonLd) && is_array($jsonLd)): ?>
        <?php
        $jsonLdBlocks = (isset($jsonLd[0]) && is_array($jsonLd[0]) && !isset($jsonLd['@context']))
            ? $jsonLd
            : [$jsonLd];
        foreach ($jsonLdBlocks as $block) {
            if (is_array($block)) {
                echo seoJsonLdScript($block);
            }
        }
        ?>
    <?php endif; ?>
</head>
<body class="<?= h($bodyClass) ?>" data-page="<?= h($activePage) ?>"<?= $user ? ' data-logged-in="1" data-user-id="' . (int)$user['id'] . '" data-unread-messages="' . (int)$unreadMessages . '" data-unread-notifications="' . (int)$unreadNotifications . '"' : '' ?>>
<a class="skip-link" href="#main-content">Preskoči na sadržaj</a>
<?php if (!$minimalHeader): ?>
    <div class="topbar">
        <div class="topbar-inner">
            <span><?= h(siteTagline()) ?></span>
            <div class="topbar-links">
                <?php
                $tgFollow = trim((string)($site['telegram_channel_url'] ?? ''));
                $viberFollow = trim((string)($site['viber_community_url'] ?? ''));
                ?>
                <?php if ($tgFollow !== ''): ?>
                    <a href="<?= h($tgFollow) ?>" target="_blank" rel="noopener noreferrer">Telegram</a>
                <?php endif; ?>
                <?php if ($viberFollow !== ''): ?>
                    <a href="<?= h($viberFollow) ?>" target="_blank" rel="noopener noreferrer">Viber</a>
                <?php endif; ?>
                <a href="/procena" style="font-weight:bold;">Proveri vrednost telefona</a>
                <a href="/cene-polovnih-telefona">Cene</a>
                <a href="/servisi">Firme</a>
                <a href="/vodici">Vodiči</a>
                <a href="/provera-imei">Provera IMEI</a>
                <?php if ($user): ?>
                    <a href="/logout.php">Odjava</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <header class="header">
        <div class="header-inner">
            <div class="header-row">
                <a href="/" class="logo" aria-label="<?= h((string)($site['site_name'] ?? 'KupiTelefon')) ?>">
                    <picture>
                        <source srcset="/assets/img/logo-mark-sm.webp" type="image/webp">
                        <img class="logo-mark" src="/assets/img/logo-mark-sm.png" alt="KupiTelefon.rs" width="36" height="36" decoding="async">
                    </picture>
                    <span class="logo-text">
                        <span class="logo-telefon"><?= h((string)$site['logo_telefon']) ?></span><span class="logo-berza"><?= h((string)$site['logo_berza']) ?></span>
                    </span>
                </a>
                <div class="header-user-mobile">
                    <a class="mobile-header-katalog<?= ($activePage ?? '') === 'katalog' ? ' is-on' : '' ?>" href="/katalog">Katalog</a>
                    <button type="button" class="mobile-menu-btn nav-with-badge" data-open-account-menu aria-label="Meni" aria-expanded="false" aria-controls="mobile-account-menu">
                        <span class="mobile-menu-btn-icon" aria-hidden="true">☰</span>
                        <span class="mobile-menu-btn-label">Meni</span>
                        <?= $user ? renderUnreadBadge($unreadMessages + $unreadNotifications) : '' ?>
                    </button>
                </div>
            </div>

            <?php if ($showSearch): ?>
                <form class="search-area" method="GET" action="/oglasi" data-search-form autocomplete="off" id="search">
                    <div class="search-wrap">
                        <input class="search-input" type="search" name="q" value="<?= h($searchValue) ?>" placeholder="<?= h((string)$site['search_placeholder']) ?>" data-search-input autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="search-suggest">
                        <div id="search-suggest" class="search-suggest" data-search-suggest hidden role="listbox"></div>
                    </div>
                    <button class="search-btn" type="submit">Pretraži</button>
                </form>
            <?php endif; ?>

            <a class="btn-post" href="<?= $user ? '/postavi-oglas' : '/prijava' ?>" title="Besplatno postavljanje oglasa">+ Postavi oglas</a>
            <div class="header-user">
                <?php if ($user): ?>
                    <span class="header-user-name" title="<?= h((string)$user['full_name']) ?>"><?= h((string)$user['full_name']) ?></span>
                    <nav class="header-nav" aria-label="Nalog">
                        <?php if (!empty($site['enable_messages'])): ?>
                            <a class="header-nav-link nav-with-badge" href="/poruke.php" title="Poruke">
                                <svg class="header-nav-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8A2.5 2.5 0 0 1 17.5 16H9.2L5.4 19.1a.75.75 0 0 1-1.2-.6V5.5Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                                </svg>
                                <span class="header-nav-label">Poruke</span>
                                <?= renderUnreadBadge($unreadMessages) ?>
                            </a>
                        <?php endif; ?>
                        <a class="header-nav-link nav-with-badge" href="/nalog.php" title="Moj nalog">
                            <svg class="header-nav-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <circle cx="12" cy="8.2" r="3.2" fill="none" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M5.5 19.2c1.4-3 3.7-4.5 6.5-4.5s5.1 1.5 6.5 4.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                            <span class="header-nav-label">Moj nalog</span>
                            <?= renderUnreadBadge($unreadNotifications) ?>
                        </a>
                        <?php if (isAdmin()): ?>
                            <a class="header-nav-link header-nav-admin" href="/dashboard.php" title="Admin panel">
                                <svg class="header-nav-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M12 3.5 19.5 7v4.2c0 4.6-3 7.8-7.5 9.3-4.5-1.5-7.5-4.7-7.5-9.3V7L12 3.5Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                                    <path d="M9.2 12.1 11 13.9l3.8-3.8" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span class="header-nav-label">Admin</span>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php else: ?>
                    <nav class="header-nav" aria-label="Prijava">
                        <a class="header-nav-link" href="/prijava" title="Prijava">
                            <svg class="header-nav-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path d="M10 4H6.5A2.5 2.5 0 0 0 4 6.5v11A2.5 2.5 0 0 0 6.5 20H10" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                <path d="M10.5 12H20m0 0-3.2-3.2M20 12l-3.2 3.2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span class="header-nav-label">Prijava</span>
                        </a>
                        <?php if (!empty($site['enable_registration'])): ?>
                            <a class="header-nav-link header-nav-primary" href="/registracija" title="Registracija">
                                <span class="header-nav-label">Registracija</span>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </header>
<?php else: ?>
    <header class="header">
        <div class="header-inner">
            <div class="header-row">
                <a href="/" class="logo" aria-label="<?= h((string)($site['site_name'] ?? 'KupiTelefon')) ?>">
                    <picture>
                        <source srcset="/assets/img/logo-mark-sm.webp" type="image/webp">
                        <img class="logo-mark" src="/assets/img/logo-mark-sm.png" alt="KupiTelefon.rs" width="36" height="36" decoding="async">
                    </picture>
                    <span class="logo-text">
                        <span class="logo-telefon"><?= h((string)$site['logo_telefon']) ?></span><span class="logo-berza"><?= h((string)$site['logo_berza']) ?></span>
                    </span>
                </a>
            </div>
        </div>
    </header>
<?php endif; ?>

<?php if (!$minimalHeader && function_exists('renderPhoneCatalogNav')): ?>
    <?= renderPhoneCatalogNav() ?>
<?php endif; ?>

<span id="main-content" tabindex="-1"></span>

<?php if ($flash): ?>
    <div class="container" style="padding-top:12px;">
        <div class="alert alert-<?= h($flash['type']) ?>" role="alert"><?= h($flash['message']) ?></div>
    </div>
<?php endif; ?>

<?php if ($user && $unreadMessages > 0 && ($activePage ?? '') !== 'poruke'): ?>
    <?php
    $umMod10 = $unreadMessages % 10;
    $umMod100 = $unreadMessages % 100;
    $toastHeading = ($umMod10 === 1 && $umMod100 !== 11)
        ? 'Nova poruka'
        : (($umMod10 >= 2 && $umMod10 <= 4 && ($umMod100 < 12 || $umMod100 > 14)) ? 'Nove poruke' : 'Novih poruka');
    $toastSub = ($umMod10 === 1 && $umMod100 !== 11)
        ? 'Imaš 1 nepročitanu poruku.'
        : (($umMod10 >= 2 && $umMod10 <= 4 && ($umMod100 < 12 || $umMod100 > 14))
            ? 'Imaš ' . (int)$unreadMessages . ' nepročitane poruke.'
            : 'Imaš ' . (int)$unreadMessages . ' nepročitanih poruka.');
    ?>
    <div class="msg-toast" data-msg-toast role="status" aria-live="polite">
        <div class="msg-toast-inner">
            <strong><?= h($toastHeading) ?></strong>
            <span><?= h($toastSub) ?></span>
            <a href="/poruke.php">Otvori inbox</a>
            <button type="button" class="msg-toast-close" data-msg-toast-close aria-label="Zatvori">×</button>
        </div>
    </div>
<?php endif; ?>
