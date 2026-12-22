<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $requestPath === '/kako-radi.php') {
    header('Location: /kako-radi', true, 301);
    exit;
}

$pageTitle = 'Kako radi — KupiTelefon';
$pageDescription = 'Kako kupovati i prodavati telefone, tablete i pametne satove na KupiTelefon, i kako pronaći servis.';
$canonicalUrl = absoluteUrl('/kako-radi');
$activePage = '';
$showSearch = true;
$jsonLd = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => 'Kako radi KupiTelefon',
        'url' => $canonicalUrl,
        'description' => $pageDescription,
        'isPartOf' => ['@type' => 'WebSite', 'name' => seoSiteName(), 'url' => absoluteUrl('/')],
    ],
    seoBreadcrumbJsonLd([
        ['name' => 'Početna', 'url' => absoluteUrl('/')],
        ['name' => 'Kako radi', 'url' => $canonicalUrl],
    ]),
];

require __DIR__ . '/partials/layout-start.php';
?>

<div class="main-wrap">
    <main class="content">
        <div class="breadcrumb"><a href="/">Početna</a> › Kako radi</div>

        <article class="form-card prose-card">
            <h1 style="font-size:24px;margin-bottom:14px;">Kako radi KupiTelefon</h1>
            <div class="guide-body">
                <h2>1. Pretraži oglase</h2>
                <p>Filtriraj telefone, tablete, pametne satove, delove i servisne usluge po brendu, gradu, ceni i zdravlju baterije (BH).</p>

                <h2>2. Postavi oglas besplatno</h2>
                <p>Napravi nalog, dodaj fotografije i objavi telefon, opremu, deo ili servisnu uslugu bez provizije.</p>

                <h2>3. Kontaktiraj prodavca ili servis</h2>
                <p>Pozovi direktno ili pošalji poruku kroz sistem. Kupovina i plaćanje su dogovor između vas — KupiTelefon nije posrednik.</p>
            </div>
            <div class="form-actions-row" style="margin-top:16px;">
                <a class="btn-sm btn-sm-primary" href="<?= isLoggedIn() ? '/postavi-oglas' : '/registracija' ?>"><?= isLoggedIn() ? '+ Postavi oglas' : 'Napravi besplatan nalog' ?></a>
                <a class="btn-sm" href="/oglasi">Pregledaj oglase</a>
                <a class="btn-sm" href="/katalog">Katalog telefona</a>
            </div>
        </article>

        <article class="form-card prose-card" style="margin-top:14px;">
            <h2 style="font-size:20px;margin-bottom:12px;">Saveti pre kupovine</h2>
            <div class="guide-body">
                <ul>
                    <li>Lično preuzimanje i provera uređaja pre uplate.</li>
                    <li><a href="/provera-imei">Proveri IMEI</a>, stanje baterije i da li telefon radi na tvojoj mreži.</li>
                    <li>Ne šalji avans nepoznatim osobama.</li>
                    <li>Sumnjiv oglas prijavi — link se nalazi na svakoj stranici oglasa.</li>
                </ul>
                <p>Više detalja pročitaj u <a href="/vodici">vodičima za kupovinu</a> i u <a href="/uslovi">Uslovima korišćenja</a>.</p>
            </div>
            <div class="form-actions-row" style="margin-top:16px;">
                <a class="btn-sm btn-sm-primary" href="/provera-imei">Besplatna IMEI provera</a>
                <a class="btn-sm" href="/vodici">Pročitaj vodiče</a>
            </div>
        </article>
    </main>
</div>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
