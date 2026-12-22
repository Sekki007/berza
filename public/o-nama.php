<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $requestPath === '/o-nama.php') {
    header('Location: /o-nama', true, 301);
    exit;
}

$pageTitle = 'O nama — KupiTelefon.rs';
$pageDescription = 'KupiTelefon.rs je specijalizovana platforma u Srbiji za kupovinu, prodaju i zamenu novih i polovnih telefona, tableta, satova, opreme, delova i pronalaženje servisa.';
$canonicalUrl = absoluteUrl('/o-nama');
$activePage = '';
$showSearch = true;
$jsonLd = [
    seoOrganizationJsonLd(),
    [
        '@context' => 'https://schema.org',
        '@type' => 'AboutPage',
        'name' => 'O nama — KupiTelefon.rs',
        'url' => $canonicalUrl,
        'description' => $pageDescription,
        'mainEntity' => seoOrganizationJsonLd(),
    ],
    seoBreadcrumbJsonLd([
        ['name' => 'Početna', 'url' => absoluteUrl('/')],
        ['name' => 'O nama', 'url' => $canonicalUrl],
    ]),
];

$site = siteSettings();
$contactPhone = trim((string)($site['contact_phone'] ?? '062-660-160'));
$contactEmail = trim((string)($site['contact_email'] ?? 'podrska@kupitelefon.rs'));
if ($contactEmail === '' || !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
    $contactEmail = 'podrska@kupitelefon.rs';
}

require __DIR__ . '/partials/layout-start.php';
?>

<div class="main-wrap">
    <main class="content">
        <div class="breadcrumb"><a href="/">Početna</a> › O nama</div>

        <article class="form-card prose-card">
            <h1 style="font-size:24px;margin-bottom:14px;">O platformi KupiTelefon.rs</h1>
            <div class="guide-body">
                <p><strong>KupiTelefon.rs</strong> je specijalizovani oglasnik i mobilna aplikacija namenjena tržištu Srbije za kupovinu, prodaju i zamenu novih i polovnih mobilnih telefona, tableta, pametnih satova, rezervnih delova, opreme i pronalaženje pouzdanih servisa.</p>

                <h2>Šta izdvaja KupiTelefon.rs</h2>
                <ul>
                    <li><strong>Fokus isključivo na mobilne uređaje:</strong> filteri po brendu, modelu, memoriji, zdravlju baterije (BH%), stanju, gradu i tipu oglasa (prodaja, kupovina, zamena).</li>
                    <li><strong>Katalog i procena cena:</strong> <a href="/katalog">katalog modela</a> sa specifikacijama i <a href="/procena">procena vrednosti</a> zasnovana na realnim oglasima.</li>
                    <li><strong>Bezbednost i provera:</strong> <a href="/provera-imei">besplatna IMEI provera</a>, ocene prodavaca i praktični <a href="/vodici">vodiči za kupovinu</a>.</li>
                    <li><strong>Izlozi za radnje i servise:</strong> prodavnice i serviseri mogu imati svoj mini sajt i katalog ponude u <a href="/servisi">direktorijumu firmi</a>.</li>
                    <li><strong>Direktna komunikacija:</strong> poruke na platformi, poziv, Viber i WhatsApp bez posrednika i bez provizije.</li>
                </ul>

                <h2>Kontakt i aplikacija</h2>
                <p>
                    E-mail: <a href="mailto:<?= h($contactEmail) ?>"><?= h($contactEmail) ?></a>
                    <?php if ($contactPhone !== ''): ?>
                        · Telefon: <a href="tel:<?= h(preg_replace('/\s+/', '', $contactPhone) ?? $contactPhone) ?>"><?= h($contactPhone) ?></a>
                    <?php endif; ?>
                </p>
                <p>Dostupna je i zvanična <a href="https://play.google.com/store/apps/details?id=rs.kupitelefon.app" target="_blank" rel="noopener noreferrer">KupiTelefon.rs Android aplikacija</a> na Google Play prodavnici.</p>
            </div>
            <div class="form-actions-row" style="margin-top:16px;">
                <a class="btn-sm btn-sm-primary" href="/oglasi">Pregledaj oglase</a>
                <a class="btn-sm" href="/kako-radi">Kako radi</a>
                <a class="btn-sm" href="/faq">Česta pitanja</a>
            </div>
        </article>
    </main>
</div>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
