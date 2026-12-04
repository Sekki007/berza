<?php
/** @var string $adminPage */
$adminPage = $adminPage ?? 'dashboard';
$openReports = function_exists('getOpenReportsCount') ? getOpenReportsCount() : 0;
$pendingTop = function_exists('getPendingTopOrdersCount') ? getPendingTopOrdersCount() : 0;
$pendingCredits = function_exists('getPendingCreditDepositsCount') ? getPendingCreditDepositsCount() : 0;
$expiringSoon = function_exists('getAdsExpiringSoonCount') ? getAdsExpiringSoonCount(7) : 0;
$unreadSupport = function_exists('getUnreadSupportThreadsCount') ? getUnreadSupportThreadsCount() : 0;

$adminLinks = [
    ['id' => 'dashboard', 'href' => '/dashboard.php', 'label' => 'Dashboard'],
    ['id' => 'support', 'href' => '/admin_support.php', 'label' => 'Podrška' . ($unreadSupport > 0 ? " ($unreadSupport)" : '')],
    ['id' => 'reports', 'href' => '/admin_reports.php', 'label' => 'Prijave' . ($openReports > 0 ? " ($openReports)" : '')],
    ['id' => 'users', 'href' => '/admin_users.php', 'label' => 'Korisnici'],
    ['id' => 'ads', 'href' => '/ads.php', 'label' => 'Oglasi'],
    ['id' => 'expiry', 'href' => '/admin_expiry.php', 'label' => 'Istek' . ($expiringSoon > 0 ? " ($expiringSoon)" : '')],
    ['id' => 'import', 'href' => '/admin_import.php', 'label' => 'KP uvoz'],
    ['id' => 'phone-catalog', 'href' => '/admin_phone_catalog.php', 'label' => 'Katalog telefona'],
    ['id' => 'cleanup', 'href' => '/admin_cleanup.php', 'label' => 'Čišćenje'],
    ['id' => 'top', 'href' => '/admin_top.php', 'label' => 'TOP' . ($pendingTop > 0 ? " ($pendingTop)" : '')],
    ['id' => 'credits', 'href' => '/admin_credits.php', 'label' => 'Krediti' . ($pendingCredits > 0 ? " ($pendingCredits)" : '')],
    ['id' => 'imei', 'href' => '/admin_imei.php', 'label' => 'IMEI cene'],
    ['id' => 'analytics', 'href' => '/admin_analytics.php', 'label' => 'Posete (GA)'],
    ['id' => 'guides', 'href' => '/admin_guides.php', 'label' => 'Vodiči'],
    ['id' => 'settings', 'href' => '/admin_settings.php', 'label' => 'Podešavanja'],
    ['id' => 'widget', 'href' => '/admin_widget.php', 'label' => 'Widget kodovi'],
    ['id' => 'new-ad', 'href' => '/ad_form.php', 'label' => '+ Novi oglas'],
];
?>
<nav class="admin-mobile-nav" aria-label="Admin meni">
    <?php foreach ($adminLinks as $link): ?>
        <a href="<?= h($link['href']) ?>" class="<?= $adminPage === $link['id'] ? 'active' : '' ?>"<?= $adminPage === $link['id'] ? ' aria-current="page"' : '' ?>><?= h($link['label']) ?></a>
    <?php endforeach; ?>
    <a href="/poruke.php">Poruke</a>
    <a href="/">← Sajt</a>
</nav>
<aside class="admin-sidebar">
    <div class="admin-sidebar-head">Admin panel</div>
    <nav class="admin-sidebar-nav" aria-label="Admin navigacija">
        <?php foreach ($adminLinks as $link): ?>
            <a href="<?= h($link['href']) ?>" class="<?= $adminPage === $link['id'] ? 'active' : '' ?>"<?= $adminPage === $link['id'] ? ' aria-current="page"' : '' ?>><?= h($link['label']) ?></a>
        <?php endforeach; ?>
        <a href="/poruke.php">Poruke</a>
        <a href="/">← Nazad na sajt</a>
    </nav>
</aside>
