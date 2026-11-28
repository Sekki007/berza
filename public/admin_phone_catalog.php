<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
requireAdmin();

$pageTitle = 'Katalog telefona — Admin';
$activePage = 'nalog';
$showSearch = false;
$adminPage = 'phone-catalog';

$bundle = phoneCatalogBundle();
$currentCount = !empty($bundle['ok']) ? count($bundle['models']) : 0;
$withSpecs = 0;
$byBrandCounts = [];
if (!empty($bundle['ok'])) {
    foreach ($bundle['models'] as $model) {
        if (($model['specs'] ?? []) !== []) {
            $withSpecs++;
        }
        $slug = (string)($model['brand_slug'] ?? '');
        if ($slug !== '') {
            $byBrandCounts[$slug] = ($byBrandCounts[$slug] ?? 0) + 1;
        }
    }
}

$adGroups = phoneCatalogCollectAdModelGroups();
$adGap = phoneCatalogAdModelGapSummary($adGroups);
$missingGroups = $adGap['missing'];
$noSpecsGroups = array_values(array_filter(
    $adGroups,
    static fn(array $g): bool => ($g['status'] ?? '') === 'linked' && empty($g['has_specs'])
));

$adsResultFlash = $_SESSION['phone_catalog_ads_result'] ?? null;
unset($_SESSION['phone_catalog_ads_result']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('/admin_phone_catalog.php');
    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'add_from_ads' || $action === 'add_from_ads_all') {
        $keys = [];
        if ($action === 'add_from_ads') {
            $rawKeys = $_POST['keys'] ?? [];
            if (!is_array($rawKeys)) {
                $rawKeys = [];
            }
            foreach ($rawKeys as $key) {
                $key = trim((string)$key);
                if ($key !== '') {
                    $keys[] = $key;
                }
            }
            if ($keys === []) {
                setFlash('danger', 'Izaberi bar jedan model sa liste.');
                header('Location: /admin_phone_catalog.php#ads-models');
                exit;
            }
        }
        $linkAfter = !empty($_POST['link_after']);
        $result = phoneCatalogAddModelsFromAds($keys, true, $linkAfter);
        if (empty($result['ok'])) {
            setFlash('danger', 'Dodavanje nije uspelo: ' . (string)($result['error'] ?? 'greška'));
        } else {
            $_SESSION['phone_catalog_ads_result'] = $result;
            $s = $result['summary'];
            $msg = 'Dodato u katalog: ' . (int)$s['added']
                . ' (preskočeno postojećih ' . (int)$s['skipped_existing']
                . ', ukupno modela ' . (int)$s['total'] . ').';
            if (!empty($result['linked']) && is_array($result['linked'])) {
                $msg .= ' Povezano oglasa: ' . (int)$result['linked']['linked']
                    . ', već povezano ' . (int)$result['linked']['already']
                    . ', bez poklapanja ' . (int)$result['linked']['unmatched'] . '.';
            }
            setFlash('success', $msg);
        }
        header('Location: /admin_phone_catalog.php#ads-models');
        exit;
    }

    if ($action === 'cleanup') {
        $removeUnused = !empty($_POST['remove_unused']);
        $res = phoneCatalogCleanup(true, $removeUnused);
        if (empty($res['ok'])) {
            setFlash('danger', 'Čišćenje nije uspelo: ' . (string)($res['error'] ?? 'greška'));
        } else {
            setFlash('success', 'Obrisano modela: ' . (int)$res['removed']
                . ' (ispravljeno ' . count($res['fixed']) . ', smeće ' . count($res['junk']) . ', bez oglasa ' . count($res['unused']) . ').'
                . ' Oglasa prebačeno na čist model: ' . (int)$res['ads_relinked']
                . ', skinuta veza: ' . (int)$res['ads_unlinked'] . '. Ostalo modela: ' . (int)$res['total_after'] . '.');
        }
        header('Location: /admin_phone_catalog.php#cleanup');
        exit;
    }

    if ($action === 'ai_settings') {
        phoneCatalogAiSaveSettings([
            'api_key' => (string)($_POST['api_key'] ?? ''),
            'clear_key' => !empty($_POST['clear_key']),
            'model' => (string)($_POST['model'] ?? ''),
            'enabled' => !empty($_POST['enabled']),
            'web_search' => !empty($_POST['web_search']),
            'daily_limit' => (int)($_POST['daily_limit'] ?? 50),
        ]);
        $msg = 'AI podešavanja su sačuvana.';
        if (phoneCatalogAiApiKey() !== '') {
            $test = phoneCatalogAiTestConnection();
            $msg .= ' ' . $test['message'];
            setFlash($test['ok'] ? 'success' : 'danger', $msg);
        } else {
            setFlash('success', $msg . ' Ključ nije unet.');
        }
        header('Location: /admin_phone_catalog.php#ai-specs');
        exit;
    }

    if ($action === 'ai_retry_unknown') {
        $n = phoneCatalogAiResetUnknown();
        $limit = max(1, min(1000, (int)($_POST['limit'] ?? 50)));
        if (phoneCatalogAiStartBackgroundFill($limit)) {
            setFlash('success', 'Ponovo se pitaju nepoznati modeli (' . $n . ')' . (phoneCatalogAiWebSearchEnabled() ? ', sa pretragom weba' : '') . '. Radi u pozadini.');
        } else {
            setFlash('danger', 'Popunjavanje već radi. Sačekaj da se završi.');
        }
        header('Location: /admin_phone_catalog.php#ai-specs');
        exit;
    }

    if ($action === 'ai_test') {
        $test = phoneCatalogAiTestConnection();
        setFlash($test['ok'] ? 'success' : 'danger', $test['message']);
        header('Location: /admin_phone_catalog.php#ai-specs');
        exit;
    }

    if ($action === 'ai_fill') {
        // Ne radi u ovom zahtevu (nginx timeout): pokreni u pozadini i vrati stranicu odmah.
        $limit = max(1, min(1000, (int)($_POST['limit'] ?? 50)));
        if (phoneCatalogAiStartBackgroundFill($limit)) {
            setFlash('success', 'Popunjavanje je pokrenuto u pozadini (do ' . $limit . ' modela). Stranica se sama osvežava; možeš je i zatvoriti.');
        } else {
            setFlash('danger', 'Popunjavanje već radi. Sačekaj da se završi.');
        }
        header('Location: /admin_phone_catalog.php#ai-specs');
        exit;
    }

    if ($action === 'link_ads') {
        $plan = phoneCatalogPlanLinks(getAllAds(), true, false);
        writeJsonFile('ads.json', $plan['ads']);
        $ls = $plan['summary'];
        setFlash(
            'success',
            'Povezivanje oglasa: novo ' . (int)$ls['linked']
            . ', već ' . (int)$ls['already']
            . ', bez poklapanja ' . (int)$ls['unmatched']
            . ', dvosmisleno ' . (int)$ls['ambiguous'] . '.'
        );
        header('Location: /admin_phone_catalog.php#ads-models');
        exit;
    }

    setFlash('danger', 'Nepoznata akcija.');
    header('Location: /admin_phone_catalog.php');
    exit;
}

require __DIR__ . '/partials/layout-start.php';
?>

<div class="main-wrap admin-wrap">
    <?php require __DIR__ . '/partials/admin-sidebar.php'; ?>

    <main class="content">
        <div class="breadcrumb"><a href="/index.php">Početna</a> › <a href="/dashboard.php">Admin</a> › Katalog telefona</div>
        <h2 style="font-size:18px;margin-bottom:12px;">Katalog telefona</h2>

        <div class="stats-grid" style="margin-bottom:12px;">
            <div class="stat-card"><div class="label">Modela u katalogu</div><div class="value"><?= (int)$currentCount ?></div></div>
            <div class="stat-card"><div class="label">Sa specifikacijama</div><div class="value"><?= (int)$withSpecs ?></div></div>
            <div class="stat-card"><div class="label">Modela na oglasima</div><div class="value"><?= (int)$adGap['total'] ?></div></div>
            <div class="stat-card"><div class="label">Nedostaju u katalogu</div><div class="value"><?= (int)count($missingGroups) ?></div></div>
            <div class="stat-card"><div class="label">Skladište</div><div class="value" style="font-size:14px;"><?= h(storageDriver()) ?></div></div>
        </div>

        <?php $cleanupPlan = phoneCatalogCleanup(false, true); ?>
        <div class="form-card" id="cleanup" style="padding:16px;margin-bottom:14px;">
            <h3 style="margin:0 0 8px;font-size:16px;">Čišćenje kataloga</h3>
            <p style="margin:0 0 12px;color:var(--text-muted);font-size:14px;line-height:1.45;">
                Javna lista <code>/katalog</code> sada podrazumevano prikazuje samo modele sa aktivnim oglasima.
                Ovde možeš i da obrišeš <strong>smeće</strong> (loše upisani modeli iz oglasa: „Telefon“, „128GB“, samo „iPhone“, opis umesto modela…)
                i modele <strong>bez ijednog oglasa</strong>. Prljavi nazivi pravih telefona („S25 12/256gb Dual Sim Novo“) se spajaju u čist model („Galaxy S25“). Briše se svaki model bez povezanog oglasa.
                Oglasi ostaju isti, skida im se samo veza sa obrisanim modelom.
            </p>
            <div style="display:flex;flex-wrap:wrap;gap:10px 16px;margin-bottom:12px;font-size:13px;color:var(--text-muted);">
                <span>Ispravlja se: <strong style="color:var(--text);"><?= count($cleanupPlan['fixed']) ?></strong></span>
                <span>Smeće: <strong style="color:var(--text);"><?= count($cleanupPlan['junk']) ?></strong></span>
                <span>Bez oglasa: <strong style="color:var(--text);"><?= count($cleanupPlan['unused']) ?></strong></span>
                <span>Posle čišćenja: <strong style="color:var(--text);"><?= (int)$cleanupPlan['total_after'] ?></strong> od <?= (int)$cleanupPlan['total_before'] ?></span>
            </div>
            <?php
            $cleanupRows = [];
            foreach ($cleanupPlan['fixed'] as $row) {
                $row['reason'] = '→ ' . $row['brand'] . ' ' . $row['fix_to'];
                $cleanupRows[] = $row;
            }
            $cleanupRows = array_merge($cleanupRows, $cleanupPlan['junk'], $cleanupPlan['unused']);
            ?>
            <?php if ($cleanupRows !== []): ?>
                <div style="overflow:auto;max-height:300px;border:1px solid var(--border);border-radius:10px;margin-bottom:12px;">
                    <table class="table" style="margin:0;font-size:13px;">
                        <thead><tr><th>Model</th><th>ID</th><th>Oglasa</th><th>Razlog</th></tr></thead>
                        <tbody>
                            <?php foreach (array_slice($cleanupRows, 0, 300) as $row): ?>
                                <tr>
                                    <td><?= h($row['label']) ?></td>
                                    <td><code><?= h($row['id']) ?></code></td>
                                    <td><?= (int)$row['ads'] ?></td>
                                    <td><?= h($row['reason']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <form method="post" action="/admin_phone_catalog.php" onsubmit="return confirm('Obrisati izabrane modele iz kataloga? Oglasi ostaju.');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="cleanup">
                    <label style="display:inline-flex;align-items:center;gap:6px;margin-right:8px;font-size:13px;">
                        <input type="checkbox" name="remove_unused" value="1" checked>
                        obriši i modele bez oglasa
                    </label>
                    <button type="submit" class="btn" style="background:#c62828;color:#fff;">Očisti katalog</button>
                </form>
            <?php else: ?>
                <p style="margin:0;font-size:14px;color:var(--text-muted);">Katalog je čist.</p>
            <?php endif; ?>
        </div>

        <div class="form-card" id="ai-specs" style="padding:16px;margin-bottom:14px;">
            <h3 style="margin:0 0 8px;font-size:16px;">AI specifikacije (ChatGPT / OpenAI)</h3>
            <p style="margin:0 0 12px;color:var(--text-muted);font-size:14px;line-height:1.45;">
                Kad neko objavi oglas telefona, model se automatski dodaje u katalog i povezuje sa oglasom,
                a specifikacije se povlače preko OpenAI API-ja (posle slanja odgovora, oglas ne čeka).
                AI puni samo modele bez specifikacija; postojeće (npr. proizvođačke) se ne diraju.
                Na stranici modela piše da su podaci generisani AI.
            </p>
            <div style="display:flex;flex-wrap:wrap;gap:10px 16px;margin-bottom:12px;font-size:13px;color:var(--text-muted);">
                <span>Status: <strong style="color:var(--text);"><?= phoneCatalogAiEnabled() ? 'uključeno (' . h(phoneCatalogAiModelName()) . ')' : 'isključeno' ?></strong></span>
                <span>Modela bez spekova: <strong style="color:var(--text);"><?= (int)($currentCount - $withSpecs) ?></strong></span>
                <span>AI poziva danas: <strong style="color:var(--text);"><?= (int)phoneCatalogAiCallsToday() ?> / <?= (int)phoneCatalogAiDailyLimit() ?></strong></span>
            </div>
            <?php
            $aiStored = phoneCatalogAiStoredSettings();
            $aiKeySource = phoneCatalogAiKeySource();
            $aiEnabledChecked = array_key_exists('enabled', $aiStored) ? !empty($aiStored['enabled']) : true;
            ?>
            <form method="post" action="/admin_phone_catalog.php" autocomplete="off" style="border:1px solid var(--border);border-radius:10px;padding:12px;margin-bottom:12px;display:grid;gap:10px;max-width:560px;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="ai_settings">
                <strong style="font-size:14px;">ChatGPT API veza</strong>
                <label style="display:grid;gap:4px;font-size:13px;">
                    OpenAI API ključ
                    <input type="password" name="api_key" value="" placeholder="<?= $aiKeySource !== '' ? h(phoneCatalogAiMaskedKey()) . ' — ostavi prazno da zadržiš' : 'sk-...' ?>" autocomplete="new-password" spellcheck="false">
                    <span style="color:var(--text-muted);font-size:12px;">
                        <?php if ($aiKeySource === 'admin'): ?>Ključ je sačuvan u admin panelu (<?= h(phoneCatalogAiMaskedKey()) ?>).
                        <?php elseif ($aiKeySource === 'env'): ?>Trenutno se koristi ključ iz .env (<?= h(phoneCatalogAiMaskedKey()) ?>). Ključ unet ovde ima prednost.
                        <?php else: ?>Ključ napravi na platform.openai.com → API keys.<?php endif; ?>
                    </span>
                </label>
                <?php if ($aiKeySource === 'admin'): ?>
                    <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;">
                        <input type="checkbox" name="clear_key" value="1"> obriši sačuvan ključ
                    </label>
                <?php endif; ?>
                <label style="display:grid;gap:4px;font-size:13px;">
                    Model
                    <input name="model" value="<?= h(phoneCatalogAiModelName()) ?>" placeholder="gpt-4o-mini" spellcheck="false">
                </label>
                <label style="display:grid;gap:4px;font-size:13px;">
                    Dnevni limit poziva
                    <input type="number" name="daily_limit" min="0" max="5000" value="<?= (int)phoneCatalogAiDailyLimit() ?>">
                </label>
                <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;">
                    <input type="checkbox" name="enabled" value="1" <?= $aiEnabledChecked ? 'checked' : '' ?>> AI specifikacije uključene (i automatski pri objavi oglasa)
                </label>
                <label style="display:inline-flex;align-items:flex-start;gap:6px;font-size:13px;">
                    <input type="checkbox" name="web_search" value="1" <?= phoneCatalogAiWebSearchEnabled() ? 'checked' : '' ?>>
                    <span>Pretraga interneta pre odgovora <span style="color:var(--text-muted);">(preporuka — bez nje AI ne zna telefone novije od svog znanja, npr. iPhone 17, Galaxy S26; svaki poziv je malo skuplji)</span></span>
                </label>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="submit" class="btn" style="background:var(--kp-green);color:#fff;">Sačuvaj i testiraj</button>
                    <?php if ($aiKeySource !== ''): ?>
                        <button type="submit" class="btn" formaction="/admin_phone_catalog.php" name="action" value="ai_test">Samo testiraj vezu</button>
                    <?php endif; ?>
                </div>
            </form>
            <?php $aiJob = phoneCatalogAiJob(); $aiJobRunning = ($aiJob['status'] ?? '') === 'running'; ?>
            <?php if ($aiJob !== []): ?>
                <?php $jr = is_array($aiJob['report'] ?? null) ? $aiJob['report'] : []; ?>
                <div style="margin-bottom:12px;border:1px solid var(--border);border-radius:10px;padding:10px 12px;font-size:14px;background:<?= $aiJobRunning ? '#fff8e1' : '#f6f8f5' ?>;">
                    <strong><?= $aiJobRunning ? 'Radi u pozadini…' : (($aiJob['status'] ?? '') === 'done' ? 'Poslednje popunjavanje završeno' : 'Poslednje popunjavanje prekinuto') ?></strong>
                    <span style="color:var(--text-muted);">(<?= ($aiJob['source'] ?? '') === 'cli' ? 'komanda na serveru, ' : 'admin dugme, ' ?>počelo <?= h((string)($aiJob['started_at'] ?? '')) ?><?= !empty($aiJob['finished_at']) ? ', završeno ' . h((string)$aiJob['finished_at']) : '' ?>)</span>
                    <div style="margin-top:4px;">
                        Popunjeno: <strong><?= (int)($jr['filled'] ?? 0) ?></strong>
                        · AI ne zna: <?= (int)($jr['unknown'] ?? 0) ?>
                        · Greške: <?= (int)($jr['failed'] ?? 0) ?>
                        · Preskočeno: <?= (int)($jr['skipped'] ?? 0) ?>
                        · Novih modela: <?= (int)($jr['models_added'] ?? 0) ?>
                        · Povezano oglasa: <?= (int)($jr['ads_linked'] ?? 0) ?>
                        <?php if (isset($jr['remaining']) && !$aiJobRunning): ?> · Bez spekova ostalo: <?= (int)$jr['remaining'] ?><?php endif; ?>
                    </div>
                    <?php if (!$aiJobRunning && (int)($jr['skipped'] ?? 0) > 0 && (int)($jr['filled'] ?? 0) === 0): ?>
                        <div style="color:var(--text-muted);font-size:13px;margin-top:4px;">Preskočeni modeli su nedavno već pitani (greška: ponovo posle 6 h; „ne zna“: posle 30 dana). Za odmah: „Pitaj ponovo nepoznate“.</div>
                    <?php endif; ?>
                    <?php if ($aiJobRunning && !empty($aiJob['current'])): ?>
                        <div style="color:var(--text-muted);font-size:13px;">Trenutno: <code><?= h((string)$aiJob['current']) ?></code></div>
                    <?php endif; ?>
                    <?php if (!empty($jr['errors'])): ?>
                        <div style="color:#c62828;font-size:13px;margin-top:4px;"><?= h(implode(' | ', array_slice((array)$jr['errors'], 0, 3))) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($aiJob['error'])): ?>
                        <div style="color:#c62828;font-size:13px;margin-top:4px;"><?= h((string)$aiJob['error']) ?></div>
                    <?php endif; ?>
                </div>
                <?php if ($aiJobRunning): ?>
                    <script>setTimeout(function () { location.reload(); }, 15000);</script>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (phoneCatalogAiEnabled() && !$aiJobRunning): ?>
                <form method="post" action="/admin_phone_catalog.php" onsubmit="return confirm('Dodati modele iz oglasa, povezati oglase i popuniti specifikacije preko AI? Radi u pozadini.');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="ai_fill">
                    <label style="display:inline-flex;align-items:center;gap:6px;margin-right:8px;font-size:13px;">
                        Najviše modela
                        <select name="limit">
                            <option value="10">10</option>
                            <option value="50" selected>50</option>
                            <option value="200">200</option>
                            <option value="500">500</option>
                        </select>
                    </label>
                    <button type="submit" class="btn" style="background:var(--kp-green);color:#fff;">Popuni specifikacije (AI)</button>
                </form>
                <p style="margin:8px 0 0;font-size:12px;color:var(--text-muted);">Za sve odjednom: <code>php tools/ai_fill_phone_specs.php --apply --limit=500</code></p>
            <?php endif; ?>
            <?php $aiUnknown = phoneCatalogAiUnknownModels(); ?>
            <?php if ($aiUnknown !== []): ?>
                <details style="margin-top:12px;">
                    <summary style="cursor:pointer;font-size:14px;"><strong>AI nije prepoznao: <?= count($aiUnknown) ?> modela</strong></summary>
                    <div style="overflow:auto;max-height:300px;border:1px solid var(--border);border-radius:10px;margin:8px 0;">
                        <table class="table" style="margin:0;font-size:13px;">
                            <thead><tr><th>Model</th><th>Kada</th><th>Pretraga weba</th><th>Razlog</th></tr></thead>
                            <tbody>
                                <?php foreach (array_slice($aiUnknown, 0, 300) as $row): ?>
                                    <tr>
                                        <td><?= h($row['label']) ?> <code style="font-size:11px;"><?= h($row['id']) ?></code></td>
                                        <td><?= h($row['at']) ?></td>
                                        <td><?= $row['web'] ? 'da' : 'ne' ?></td>
                                        <td><?= h($row['error']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (phoneCatalogAiEnabled() && !$aiJobRunning): ?>
                        <form method="post" action="/admin_phone_catalog.php" onsubmit="return confirm('Ponovo pitati AI za ove modele<?= phoneCatalogAiWebSearchEnabled() ? ' (sa pretragom weba)' : '' ?>?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="ai_retry_unknown">
                            <input type="hidden" name="limit" value="<?= min(1000, max(10, count($aiUnknown) + 20)) ?>">
                            <button type="submit" class="btn" style="background:var(--kp-green);color:#fff;">Pitaj ponovo nepoznate<?= phoneCatalogAiWebSearchEnabled() ? ' (sa pretragom weba)' : '' ?></button>
                        </form>
                    <?php endif; ?>
                </details>
            <?php endif; ?>
        </div>

        <div class="form-card" id="ads-models" style="padding:16px;margin-bottom:14px;">
            <h3 style="margin:0 0 8px;font-size:16px;">Modeli sa sajta → katalog</h3>
            <p style="margin:0 0 12px;color:var(--text-muted);font-size:14px;line-height:1.45;">
                Uzima jedinstvene <strong>brand + model</strong> sa oglasa tipa <strong>telefon</strong> i <strong>sat</strong>.
                Delovi, oprema, servis, tableti i slušalice se ne ubacuju.
                Nedostajuće dodaje kao stub (identitet, bez spekova), pa može da poveže oglase.
                Specifikacije se zatim pune preko AI (sekcija iznad).
            </p>

            <div style="display:flex;flex-wrap:wrap;gap:10px 16px;margin-bottom:12px;font-size:13px;color:var(--text-muted);">
                <span>U katalogu: <strong style="color:var(--text);"><?= (int)$adGap['linked'] ?></strong></span>
                <span>Bez spekova: <strong style="color:var(--text);"><?= (int)$adGap['linked_without_specs'] ?></strong></span>
                <span>Nedostaje: <strong style="color:var(--text);"><?= (int)$adGap['unmatched'] ?></strong></span>
                <span>Dvosmisleno: <strong style="color:var(--text);"><?= (int)$adGap['ambiguous'] ?></strong></span>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;">
                <form method="post" action="/admin_phone_catalog.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="link_ads">
                    <button type="submit" class="btn">Poveži postojeće oglase</button>
                </form>
                <?php if ($missingGroups !== []): ?>
                    <form method="post" action="/admin_phone_catalog.php" onsubmit="return confirm('Dodati SVE modele koji nedostaju u katalog (bez spekova)?');">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="add_from_ads_all">
                        <label style="display:inline-flex;align-items:center;gap:6px;margin-right:8px;font-size:13px;">
                            <input type="checkbox" name="link_after" value="1" checked>
                            i poveži oglase
                        </label>
                        <button type="submit" class="btn" style="background:var(--kp-green);color:#fff;">Dodaj sve koje nedostaju</button>
                    </form>
                <?php endif; ?>
                <a class="btn" href="/katalog" target="_blank" rel="noopener">Otvori /katalog</a>
            </div>

            <?php if (is_array($adsResultFlash)): ?>
                <?php $as = $adsResultFlash['summary'] ?? []; ?>
                <div style="margin-bottom:12px;background:#e8f5e9;border:1px solid #9ccfa6;border-radius:10px;padding:12px;font-size:14px;">
                    Poslednje dodavanje: novih <?= (int)($as['added'] ?? 0) ?>,
                    preskočeno <?= (int)($as['skipped_existing'] ?? 0) ?>,
                    ukupno modela <?= (int)($as['total'] ?? 0) ?>.
                    <?php if (!empty($as['added_ids']) && is_array($as['added_ids'])): ?>
                        <div style="margin-top:6px;color:var(--text-muted);font-size:13px;">
                            Primer: <?= h(implode(', ', array_slice($as['added_ids'], 0, 12))) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($missingGroups === []): ?>
                <p style="margin:0;font-size:14px;color:var(--text-muted);">
                    Svi modeli sa oglasa telefona/satova već postoje u katalogu (ili su poklopljeni).
                </p>
            <?php else: ?>
                <form method="post" action="/admin_phone_catalog.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add_from_ads">
                    <div style="overflow:auto;max-height:420px;border:1px solid var(--border);border-radius:10px;">
                        <table class="table" style="margin:0;font-size:13px;">
                            <thead>
                                <tr>
                                    <th style="width:36px;"></th>
                                    <th>Marka</th>
                                    <th>Model (oglas)</th>
                                    <th>Predloženi ID</th>
                                    <th>Oglasa</th>
                                    <th>Aktivnih</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($missingGroups as $group): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="keys[]" value="<?= h((string)$group['key']) ?>" checked>
                                        </td>
                                        <td><?= h((string)$group['brand']) ?></td>
                                        <td><?= h((string)$group['model']) ?></td>
                                        <td><code style="font-size:12px;"><?= h((string)$group['proposed_id']) ?></code></td>
                                        <td><?= (int)$group['ad_count'] ?></td>
                                        <td><?= (int)$group['offer_count'] ?></td>
                                        <td><?= h((string)$group['status']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:10px;">
                        <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;">
                            <input type="checkbox" name="link_after" value="1" checked>
                            posle dodavanja poveži oglase
                        </label>
                        <button type="submit" class="btn" style="background:var(--kp-green);color:#fff;">Dodaj izabrane u katalog</button>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($noSpecsGroups !== []): ?>
                <details style="margin-top:14px;">
                    <summary style="cursor:pointer;font-size:14px;">
                        U katalogu, bez specifikacija (<?= count($noSpecsGroups) ?>)
                    </summary>
                    <ul style="margin:8px 0 0;padding-left:18px;font-size:13px;line-height:1.5;color:var(--text-muted);max-height:220px;overflow:auto;">
                        <?php foreach (array_slice($noSpecsGroups, 0, 80) as $group): ?>
                            <li>
                                <?= h((string)$group['brand']) ?> <?= h((string)$group['model']) ?>
                                <?php if (!empty($group['model_id'])): ?>
                                    — <code><?= h((string)$group['model_id']) ?></code>
                                <?php endif; ?>
                                (<?= (int)$group['offer_count'] ?> aktivnih)
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>
        </div>

        <p style="margin-top:14px;font-size:13px;color:var(--text-muted);">
            CLI: <code>php tools/link_phone_models.php --apply</code>
            · <code>php tools/ai_fill_phone_specs.php --apply</code>
            · <code>php tools/cleanup_phone_catalog.php --apply</code>
        </p>
    </main>
</div>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
