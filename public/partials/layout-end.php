<?php
/** @var string $activePage */
/** @var bool $hideMobileBar */

$user = currentUser();
$site = siteSettings();
$activePage = $activePage ?? 'oglasi';
$hideMobileBar = $hideMobileBar ?? false;
$unreadMessages = ($user && !empty($site['enable_messages'])) ? getUnreadMessageCount((int)$user['id']) : 0;
$unreadNotifications = $user ? getUnreadNotificationCount((int)$user['id']) : 0;
$menuDisplayName = '';
$menuShopLink = '';
if ($user) {
    $menuProfile = findUserById((int)$user['id']) ?? $user;
    $menuDisplayName = (string)(($menuProfile['shop_name'] ?? '') ?: ($menuProfile['full_name'] ?? $user['full_name'] ?? ''));
    $menuShopLink = shopUrlForUser($menuProfile);
}
?>
    <footer class="site-footer">
        <div class="site-footer-inner">
            <div class="site-footer-brand">
                <a href="/" class="site-footer-logo" aria-label="<?= h((string)($site['site_name'] ?? 'KupiTelefon')) ?>">
                    <picture>
                        <source srcset="/assets/img/logo-mark-sm.webp" type="image/webp">
                        <img class="logo-mark logo-mark-footer" src="/assets/img/logo-mark-sm.png" alt="" width="32" height="32" decoding="async">
                    </picture>
                    <span class="logo-text">
                        <span class="logo-telefon"><?= h((string)$site['logo_telefon']) ?></span><span class="logo-berza"><?= h((string)$site['logo_berza']) ?></span>
                    </span>
                </a>
                <p class="site-footer-tag"><?= h(siteTagline()) ?></p>
                <?php
                $footerPhone = trim((string)($site['contact_phone'] ?? ''));
                $footerEmail = trim((string)($site['contact_email'] ?? ''));
                if ($footerEmail === '' || !filter_var($footerEmail, FILTER_VALIDATE_EMAIL)) {
                    $footerEmail = 'podrska@kupitelefon.rs';
                }
                ?>
                    <div class="site-footer-contact">
                        <strong class="site-footer-contact-label">Kontakt</strong>
                        <?php if ($footerPhone !== ''): ?>
                            <a href="tel:<?= h(preg_replace('/\s+/', '', $footerPhone) ?? $footerPhone) ?>">Tel: <?= h($footerPhone) ?></a>
                        <?php endif; ?>
                        <a href="mailto:<?= h($footerEmail) ?>">E-mail: <?= h($footerEmail) ?></a>
                    </div>
            </div>

            <nav class="site-footer-nav" aria-label="Footer">
                <div class="site-footer-col">
                    <h4>Istraži</h4>
                    <a href="/">Početna</a>
                    <a href="/oglasi/telefoni">Telefoni</a>
                    <a href="/katalog">Katalog telefona</a>
                    <a href="/oglasi/delovi">Delovi</a>
                    <a href="/oglasi/oprema">Oprema</a>
                    <a href="/oglasi/servis">Servis</a>
                    <a href="/servisi">Firme po gradu</a>
                    <a href="/vodici">Vodiči za kupovinu</a>
                    <a href="/provera-imei">Besplatna IMEI provera</a>
                    <a href="/vodici">Vodiči</a>
                </div>
                <div class="site-footer-col">
                    <h4>Prodaja</h4>
                    <a href="/postavi-oglas">Besplatno postavljanje oglasa</a>
                    <a href="/procena">Proveri vrednost telefona</a>
                    <a href="/kako-radi">Kako radi</a>
                    <?php if (empty($user)): ?>
                        <a href="/registracija">Registracija</a>
                        <a href="/prijava">Prijava</a>
                    <?php else: ?>
                        <a href="/nalog.php?tab=oglasi">Moji oglasi</a>
                        <?php if (topPurchaseEnabled()): ?><a href="/nalog.php?tab=top">TOP isticanje</a><?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="site-footer-col">
                    <h4>Nalog</h4>
                    <?php if ($user): ?>
                        <a href="/nalog.php">Moj profil</a>
                        <?php if (!empty($site['enable_messages'])): ?><a href="/poruke.php">Poruke</a><?php endif; ?>
                        <?php if (!empty($site['enable_favorites'])): ?><a href="/favorites.php">Omiljeni</a><?php endif; ?>
                        <a href="/nalog.php?tab=obavestenja">Obaveštenja</a>
                    <?php else: ?>
                        <a href="/prijava">Prijava</a>
                        <a href="/registracija">Napravi nalog</a>
                        <a href="/kako-radi">Pomoć</a>
                    <?php endif; ?>
                    <a href="mailto:<?= h($footerEmail) ?>">Podrška</a>
                    <a href="https://play.google.com/store/apps/details?id=rs.kupitelefon.app" target="_blank" rel="noopener noreferrer">Android aplikacija</a>
                    <a href="/uslovi">Uslovi korišćenja</a>
                    <a href="/privatnost">Politika privatnosti</a>
                </div>
                <?php
                $tgFollow = trim((string)($site['telegram_channel_url'] ?? ''));
                $viberFollow = trim((string)($site['viber_community_url'] ?? ''));
                if ($tgFollow !== '' || $viberFollow !== ''):
                ?>
                <div class="site-footer-col site-footer-col--social">
                    <h4>Pratite nas</h4>
                    <p class="site-footer-social-note">Novi oglasi i novosti — zapratite kanal.</p>
                    <div class="site-footer-social">
                        <?php if ($tgFollow !== ''): ?>
                            <a class="site-social-btn site-social-btn--telegram" href="<?= h($tgFollow) ?>" target="_blank" rel="noopener noreferrer">Telegram kanal</a>
                        <?php endif; ?>
                        <?php if ($viberFollow !== ''): ?>
                            <a class="site-social-btn site-social-btn--viber" href="<?= h($viberFollow) ?>" target="_blank" rel="noopener noreferrer">Viber zajednica</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </nav>
        </div>
        <div class="site-footer-bottom">
            <div class="site-footer-bottom-inner">
                <span><?= h((string)$site['footer_copyright']) ?></span>
            </div>
        </div>
    </footer>

    <div class="mobile-menu-overlay" data-account-menu-overlay></div>
    <aside id="mobile-account-menu" class="mobile-account-menu" data-account-menu aria-hidden="true" role="dialog" aria-modal="true" aria-label="Meni naloga">
        <div class="mobile-account-menu-handle" aria-hidden="true"></div>
        <div class="mobile-account-menu-head">
            <div>
                <strong><?= $user ? h($menuDisplayName !== '' ? $menuDisplayName : 'Moj nalog') : 'Dobrodošli' ?></strong>
                <span><?= $user ? 'Prijavljen' : 'Prijavi se da upravljaš oglasima' ?></span>
            </div>
            <button type="button" class="mobile-account-menu-close" data-close-account-menu aria-label="Zatvori">×</button>
        </div>
        <nav class="mobile-account-menu-nav">
            <a href="/katalog" class="mobile-account-menu-item">
                <span class="mobile-account-menu-icon" aria-hidden="true">📖</span>
                <span class="mobile-account-menu-text">
                    <strong>Katalog telefona</strong>
                    <small>Modeli, specifikacije i aktivni oglasi</small>
                </span>
            </a>
            <a href="/provera-imei" class="mobile-account-menu-item">
                <span class="mobile-account-menu-icon" aria-hidden="true">#</span>
                <span class="mobile-account-menu-text">
                    <strong>Provera IMEI</strong>
                    <small>Besplatno proveri model telefona</small>
                </span>
            </a>
            <a href="/servisi" class="mobile-account-menu-item">
                <span class="mobile-account-menu-icon" aria-hidden="true">🔧</span>
                <span class="mobile-account-menu-text">
                    <strong>Firme po gradu</strong>
                    <small>Servis i prodaja telefona</small>
                </span>
            </a>
            <a href="/vodici" class="mobile-account-menu-item">
                <span class="mobile-account-menu-icon" aria-hidden="true">📘</span>
                <span class="mobile-account-menu-text">
                    <strong>Vodiči za kupovinu</strong>
                    <small>Saveti za bezbednu kupovinu</small>
                </span>
            </a>
            <a href="/kako-radi" class="mobile-account-menu-item">
                <span class="mobile-account-menu-icon" aria-hidden="true">ℹ</span>
                <span class="mobile-account-menu-text">
                    <strong>Kako radi</strong>
                    <small>Kratko uputstvo</small>
                </span>
            </a>
            <?php if ($user): ?>
                <a href="/nalog.php" class="mobile-account-menu-item">
                    <span class="mobile-account-menu-icon" aria-hidden="true">👤</span>
                    <span class="mobile-account-menu-text">
                        <strong>Moj nalog</strong>
                        <small>Oglasi, profil, podešavanja</small>
                    </span>
                </a>
                <?php if (creditsEnabled()): ?>
                    <a href="/nalog.php?tab=krediti" class="mobile-account-menu-item mobile-account-menu-item-accent">
                        <span class="mobile-account-menu-icon" aria-hidden="true">💰</span>
                        <span class="mobile-account-menu-text">
                            <strong>Krediti</strong>
                            <small class="mobile-account-menu-meta"><?= formatCredits(getUserCredits((int)$user['id'])) ?></small>
                        </span>
                    </a>
                <?php endif; ?>
                <?php if (topPurchaseEnabled()): ?>
                    <a href="/nalog.php?tab=top" class="mobile-account-menu-item">
                        <span class="mobile-account-menu-icon" aria-hidden="true">⭐</span>
                        <span class="mobile-account-menu-text">
                            <strong>TOP isticanje</strong>
                            <small>Plaća se kreditima</small>
                        </span>
                    </a>
                <?php endif; ?>
                <a href="/nalog.php?tab=obavestenja" class="mobile-account-menu-item">
                    <span class="mobile-account-menu-icon" aria-hidden="true">🔔</span>
                    <span class="mobile-account-menu-text">
                        <strong>Obaveštenja</strong>
                        <small>Istek oglasa i ostalo</small>
                    </span>
                    <?= renderUnreadBadge($unreadNotifications) ?>
                </a>
                <?php if (!empty($site['enable_favorites'])): ?>
                    <a href="/favorites.php" class="mobile-account-menu-item">
                        <span class="mobile-account-menu-icon" aria-hidden="true">♡</span>
                        <span class="mobile-account-menu-text">
                            <strong>Omiljeni</strong>
                            <small>Sačuvani oglasi</small>
                        </span>
                    </a>
                <?php endif; ?>
                <a href="<?= h($menuShopLink) ?>" class="mobile-account-menu-item">
                    <span class="mobile-account-menu-icon" aria-hidden="true">🏪</span>
                    <span class="mobile-account-menu-text">
                        <strong>Moj izlog</strong>
                        <small>Javni profil prodavca</small>
                    </span>
                </a>
                <?php if (isAdmin()): ?>
                    <a href="/dashboard.php" class="mobile-account-menu-item">
                        <span class="mobile-account-menu-icon" aria-hidden="true">⚙</span>
                        <span class="mobile-account-menu-text">
                            <strong>Admin panel</strong>
                            <small>Prijave, korisnici, podešavanja</small>
                        </span>
                    </a>
                <?php endif; ?>
                <?php
                $tgFollowMenu = trim((string)($site['telegram_channel_url'] ?? ''));
                $viberFollowMenu = trim((string)($site['viber_community_url'] ?? ''));
                ?>
                <?php if ($tgFollowMenu !== ''): ?>
                    <a href="<?= h($tgFollowMenu) ?>" class="mobile-account-menu-item" target="_blank" rel="noopener noreferrer">
                        <span class="mobile-account-menu-icon" aria-hidden="true">T</span>
                        <span class="mobile-account-menu-text">
                            <strong>Telegram kanal</strong>
                            <small>Prati nove oglase</small>
                        </span>
                    </a>
                <?php endif; ?>
                <?php if ($viberFollowMenu !== ''): ?>
                    <a href="<?= h($viberFollowMenu) ?>" class="mobile-account-menu-item" target="_blank" rel="noopener noreferrer">
                        <span class="mobile-account-menu-icon" aria-hidden="true">V</span>
                        <span class="mobile-account-menu-text">
                            <strong>Viber zajednica</strong>
                            <small>Pridruži se grupi</small>
                        </span>
                    </a>
                <?php endif; ?>
                <a href="/logout.php" class="mobile-account-menu-item mobile-account-menu-item-danger">
                    <span class="mobile-account-menu-icon" aria-hidden="true">↩</span>
                    <span class="mobile-account-menu-text">
                        <strong>Odjava</strong>
                        <small>Izlaz iz naloga</small>
                    </span>
                </a>
            <?php else: ?>
                <a href="/prijava" class="mobile-account-menu-item mobile-account-menu-item-accent">
                    <span class="mobile-account-menu-icon" aria-hidden="true">🔑</span>
                    <span class="mobile-account-menu-text">
                        <strong>Prijava</strong>
                        <small>Uđi u nalog</small>
                    </span>
                </a>
                <?php if (!empty($site['enable_registration'])): ?>
                    <a href="/registracija" class="mobile-account-menu-item">
                        <span class="mobile-account-menu-icon" aria-hidden="true">＋</span>
                        <span class="mobile-account-menu-text">
                            <strong>Registracija</strong>
                            <small>Napravi nalog</small>
                        </span>
                    </a>
                <?php endif; ?>
                <a href="/postavi-oglas" class="mobile-account-menu-item">
                    <span class="mobile-account-menu-icon" aria-hidden="true">📋</span>
                    <span class="mobile-account-menu-text">
                        <strong>Postavi oglas besplatno</strong>
                        <small>Bez provizije</small>
                    </span>
                </a>
                <?php
                $tgFollowMenu = trim((string)($site['telegram_channel_url'] ?? ''));
                $viberFollowMenu = trim((string)($site['viber_community_url'] ?? ''));
                ?>
                <?php if ($tgFollowMenu !== ''): ?>
                    <a href="<?= h($tgFollowMenu) ?>" class="mobile-account-menu-item" target="_blank" rel="noopener noreferrer">
                        <span class="mobile-account-menu-icon" aria-hidden="true">T</span>
                        <span class="mobile-account-menu-text">
                            <strong>Telegram kanal</strong>
                            <small>Prati nove oglase</small>
                        </span>
                    </a>
                <?php endif; ?>
                <?php if ($viberFollowMenu !== ''): ?>
                    <a href="<?= h($viberFollowMenu) ?>" class="mobile-account-menu-item" target="_blank" rel="noopener noreferrer">
                        <span class="mobile-account-menu-icon" aria-hidden="true">V</span>
                        <span class="mobile-account-menu-text">
                            <strong>Viber zajednica</strong>
                            <small>Pridruži se grupi</small>
                        </span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
    </aside>

    <?php if (!$hideMobileBar): ?>
        <nav class="mobile-bar" aria-label="Glavni meni">
            <a href="/" data-nav="oglasi" class="<?= $activePage === 'oglasi' ? 'active' : '' ?>">
                <span class="mobile-bar-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-9.5z"/></svg>
                </span>
                <span>Oglasi</span>
            </a>
            <a href="/#search" data-nav="pretraga" data-focus-search class="<?= $activePage === 'pretraga' ? 'active' : '' ?>">
                <span class="mobile-bar-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="6.5"/><path d="m16.5 16.5 4 4"/></svg>
                </span>
                <span>Pretraga</span>
            </a>
            <a href="<?= $user ? '/postavi-oglas' : '/prijava' ?>" data-nav="dodaj" class="mobile-bar-add <?= $activePage === 'dodaj' ? 'active' : '' ?>" title="Besplatno postavljanje oglasa">
                <span class="mobile-bar-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                <span>Postavi</span>
            </a>
            <a href="<?= $user ? '/poruke.php' : '/prijava' ?>" data-nav="poruke" class="nav-with-badge <?= $activePage === 'poruke' ? 'active' : '' ?>">
                <span class="mobile-bar-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M7 19.5 4 21V7a3 3 0 0 1 3-3h10a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H7.8z"/><path d="M8.5 10h7M8.5 13.5h4.5"/></svg>
                </span>
                <span>Poruke</span><?= $user ? renderUnreadBadge($unreadMessages) : '' ?>
            </a>
            <a href="<?= $user ? '/nalog.php' : '/prijava' ?>" data-nav="nalog" class="nav-with-badge <?= $activePage === 'nalog' ? 'active' : '' ?>">
                <span class="mobile-bar-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.25"/><path d="M5.5 19.2a6.5 6.5 0 0 1 13 0"/></svg>
                </span>
                <span>Nalog</span><?= $user ? renderUnreadBadge($unreadNotifications) : '' ?>
            </a>
        </nav>
    <?php endif; ?>

    <div class="pwa-install" data-pwa-install hidden>
        <div class="pwa-install-text">
            <strong data-pwa-install-title>Dodaj KupiTelefon na telefon</strong>
            <span data-pwa-install-hint>Brži pristup kao aplikacija — početni ekran.</span>
            <ol class="pwa-install-steps" data-pwa-install-steps hidden>
                <li>Tapni <strong>Share</strong> (□↑) u Safari traci</li>
                <li>Skroluj i izaberi <strong>Dodaj na početni ekran</strong></li>
                <li>Potvrdi <strong>Dodaj</strong></li>
            </ol>
        </div>
        <div class="pwa-install-actions">
            <a class="btn-sm btn-sm-primary" data-pwa-play-btn href="https://play.google.com/store/apps/details?id=rs.kupitelefon.app" target="_blank" rel="noopener noreferrer" hidden>Google Play</a>
            <button type="button" class="btn-sm btn-sm-primary" data-pwa-install-btn>Dodaj</button>
            <button type="button" class="btn-sm btn-sm-primary" data-pwa-ios-help hidden>Kako?</button>
            <button type="button" class="btn-sm" data-pwa-install-dismiss aria-label="Zatvori">Ne sad</button>
        </div>
    </div>

    <script src="<?= h(assetUrl('/assets/js/app.js')) ?>" defer></script>
    <?= renderFacebookPixelBootstrap() ?>
    <?= renderGoogleTagBootstrap() ?>
    <?= function_exists('renderOpenAiPixelBootstrap') ? renderOpenAiPixelBootstrap() : '' ?>
</body>
</html>
