<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $requestPath === '/faq.php') {
    header('Location: /faq', true, 301);
    exit;
}

$faqItems = [
    [
        'q' => 'Da li je postavljanje oglasa na KupiTelefon.rs besplatno?',
        'a' => 'Da. Registracija i postavljanje standardnih oglasa za telefone, tablete, pametne satove, delove, opremu i servise su besplatni i bez provizije od prodaje.',
    ],
    [
        'q' => 'Da li KupiTelefon.rs posreduje u plaćanju i dostavi?',
        'a' => 'Ne. KupiTelefon.rs povezuje kupce i prodavce direktno putem poziva, Vibera, WhatsApp-a i poruka na platformi. Kupovina, cena i način preuzimanja dogovaraju se direktno između korisnika.',
    ],
    [
        'q' => 'Kako da proverim polovan telefon pre kupovine?',
        'a' => 'Preporučujemo lično preuzimanje, proveru stanja baterije (BH%), ekrana i mreže, kao i naš alat za besplatnu proveru IMEI broja na /provera-imei. Detaljne savete možete pročitati u vodičima na /vodici.',
    ],
    [
        'q' => 'Kako funkcioniše procena vrednosti telefona?',
        'a' => 'Stranica /procena prikazuje okvirne prosečne cene za odabrane modele na osnovu aktivnih oglasa na platformi, kako biste lakše procenili realnu tržišnu vrednost pre kupovine ili prodaje.',
    ],
    [
        'q' => 'Mogu li radnje i servisi da otvore svoj izlog?',
        'a' => 'Da. Prodavnice i servisi mogu da kreiraju svoj javni izlog sa svim aktivnim oglasima, ocenama kupaca i mini sajtom usluga u direktorijumu na /servisi.',
    ],
    [
        'q' => 'Da li postoji mobilna aplikacija?',
        'a' => 'Da. Zvanična KupiTelefon.rs Android aplikacija je dostupna na Google Play prodavnici i podržava brzo postavljanje oglasa, napredne filtere, poruke i sačuvane pretrage.',
    ],
    [
        'q' => 'Kako da prijavim sumnjiv oglas ili kontaktiram podršku?',
        'a' => 'Na svakoj stranici oglasa postoji opcija za prijavu. Za sva dodatna pitanja možete nam pisati na podrska@kupitelefon.rs ili pozvati 062-660-160.',
    ],
];

$pageTitle = 'Česta pitanja (FAQ) — KupiTelefon.rs';
$pageDescription = 'Odgovori na najčešća pitanja o kupovini, prodaji, zameni telefona, besplatnoj IMEI proveri, izlozima i bezbednosti na KupiTelefon.rs.';
$canonicalUrl = absoluteUrl('/faq');
$activePage = '';
$showSearch = true;
$jsonLd = [
    seoFaqJsonLd($faqItems),
    seoBreadcrumbJsonLd([
        ['name' => 'Početna', 'url' => absoluteUrl('/')],
        ['name' => 'Česta pitanja', 'url' => $canonicalUrl],
    ]),
];

require __DIR__ . '/partials/layout-start.php';
?>

<div class="main-wrap">
    <main class="content">
        <div class="breadcrumb"><a href="/">Početna</a> › Česta pitanja</div>

        <article class="form-card prose-card">
            <h1 style="font-size:24px;margin-bottom:14px;">Česta pitanja (FAQ)</h1>
            <div class="guide-body">
                <?php foreach ($faqItems as $item): ?>
                    <h2><?= h($item['q']) ?></h2>
                    <p><?= h($item['a']) ?></p>
                <?php endforeach; ?>
            </div>
            <div class="form-actions-row" style="margin-top:16px;">
                <a class="btn-sm btn-sm-primary" href="/oglasi">Pregledaj oglase</a>
                <a class="btn-sm" href="/kako-radi">Kako radi</a>
                <a class="btn-sm" href="/o-nama">O nama</a>
            </div>
        </article>
    </main>
</div>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
