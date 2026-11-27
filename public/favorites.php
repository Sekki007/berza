<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$ads = getFavoriteAds();

$pageTitle = 'Omiljeni oglasi — KupiTelefon';
$robotsMeta = 'noindex,follow';
$activePage = 'nalog';
$showSearch = true;

require __DIR__ . '/partials/layout-start.php';
?>

<div class="main-wrap">
    <main class="content">
        <div class="breadcrumb"><a href="/">Početna</a> › Omiljeni oglasi</div>
        <div class="form-card">
            <h1 style="font-size:20px;margin-bottom:14px;">Omiljeni oglasi (<?= count($ads) ?>)</h1>
            <?php if (!$ads): ?>
                <div class="empty-state visible" style="margin:0;">
                    <p style="margin-bottom:12px;">Nemaš još sačuvanih oglasa. Klikni <strong>♡</strong> na bilo kom oglasu da ga sačuvaš za kasnije.</p>
                    <a class="btn-sm btn-sm-primary" href="/oglasi">Pregledaj oglase</a>
                </div>
            <?php else: ?>
                <div class="listings view-list">
                    <?php foreach ($ads as $ad): ?>
                        <?php if ((int)($ad['is_active'] ?? 1) !== 1): ?>
                            <div class="fav-inactive-wrap">
                                <span class="fav-inactive-badge">Oglas više nije aktivan</span>
                                <?php require __DIR__ . '/partials/ad-card.php'; ?>
                            </div>
                        <?php else: ?>
                            <?php require __DIR__ . '/partials/ad-card.php'; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
