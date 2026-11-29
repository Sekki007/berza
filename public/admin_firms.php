<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
requireAdmin();

$pageTitle = 'Imenik firmi — Admin';
$activePage = 'nalog';
$showSearch = false;
$adminPage = 'firms';
$self = '/admin_firms.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf($self);
    $action = (string)($_POST['action'] ?? '');
    $back = $self . (isset($_POST['back']) ? (string)$_POST['back'] : '');
    if (!str_starts_with($back, $self)) {
        $back = $self;
    }

    if ($action === 'import_city' || $action === 'import_next') {
        @set_time_limit(120);
        $city = $action === 'import_next' ? (string)(firmImportNextCity() ?? '') : trim((string)($_POST['city'] ?? ''));
        if ($city === '') {
            setFlash('danger', 'Nema grada za uvoz.');
        } else {
            $r = firmImportCity($city, true);
            if (!$r['ok']) {
                setFlash('danger', 'Uvoz ' . $city . ' nije uspeo: ' . (string)$r['error']);
            } else {
                setFlash('success', 'Uvoz ' . $city . ': na mapi ' . $r['found'] . ', telefoni ' . $r['relevant']
                    . ', novih ' . $r['added'] . ' (čekaju odobrenje), već postoji ' . $r['duplicates'] . '.');
            }
        }
        header('Location: ' . $self . '?status=pending&city=' . rawurlencode($city));
        exit;
    }

    if ($action === 'csv') {
        $csv = '';
        if (isset($_FILES['csv']['tmp_name']) && is_uploaded_file((string)$_FILES['csv']['tmp_name'])) {
            $csv = (string)file_get_contents((string)$_FILES['csv']['tmp_name'], false, null, 0, 5_000_000);
        }
        $r = firmImportCsv($csv, true);
        setFlash($r['ok'] ? 'success' : 'danger', $r['ok']
            ? 'CSV: redova ' . $r['rows'] . ', novih ' . $r['added'] . ' (čekaju odobrenje), već postoji ' . $r['duplicates'] . ', preskočeno ' . $r['skipped'] . '.'
            : 'CSV: ' . (string)$r['error']);
        header('Location: ' . $self . '?status=pending');
        exit;
    }

    if ($action === 'add' || $action === 'save') {
        $data = [
            'name' => mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120),
            'kind' => in_array($_POST['kind'] ?? '', ['service', 'shop', 'both'], true) ? (string)$_POST['kind'] : 'service',
            'city' => mb_substr(trim((string)($_POST['city'] ?? '')), 0, 60),
            'address' => mb_substr(trim((string)($_POST['address'] ?? '')), 0, 160),
            'phone' => mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 40),
            'website' => mb_substr(trim((string)($_POST['website'] ?? '')), 0, 200),
            'opening_hours' => mb_substr(trim((string)($_POST['opening_hours'] ?? '')), 0, 160),
        ];
        if ($data['website'] !== '' && filter_var($data['website'], FILTER_VALIDATE_URL) === false) {
            $data['website'] = '';
        }
        if ($data['name'] === '' || $data['city'] === '') {
            setFlash('danger', 'Naziv i grad su obavezni.');
        } elseif ($action === 'add') {
            $r = firmListingsAddCandidates([array_merge($data, ['source' => 'manual'])], true, 'approved');
            setFlash($r['added'] > 0 ? 'success' : 'danger', $r['added'] > 0 ? 'Firma je dodata i odobrena.' : 'Takva firma u tom gradu već postoji.');
        } else {
            firmListingUpdate((int)($_POST['id'] ?? 0), $data);
            setFlash('success', 'Sačuvano.');
        }
        header('Location: ' . $back);
        exit;
    }

    if ($action === 'bulk') {
        $ids = array_map('intval', (array)($_POST['ids'] ?? []));
        $to = (string)($_POST['to'] ?? '');
        $n = $ids !== [] ? firmListingsSetStatus($ids, $to) : 0;
        setFlash($n > 0 ? 'success' : 'danger', $n > 0 ? 'Promenjeno: ' . $n . '.' : 'Izaberi firme i akciju.');
        header('Location: ' . $back);
        exit;
    }

    if ($action === 'request') {
        $ok = firmListingResolveRequest((int)($_POST['id'] ?? 0), (int)($_POST['index'] ?? -1), ($_POST['decision'] ?? '') === 'approve');
        setFlash($ok ? 'success' : 'danger', $ok ? 'Zahtev je rešen.' : 'Zahtev nije pronađen.');
        header('Location: ' . $self . '#zahtevi');
        exit;
    }

    setFlash('danger', 'Nepoznata akcija.');
    header('Location: ' . $self);
    exit;
}

$counts = firmListingStatusCounts();
$requests = firmListingOpenRequests();
$state = firmImportState();
$nextCity = firmImportNextCity();
$queue = firmImportCityQueue();
$filterStatus = (string)($_GET['status'] ?? 'pending');
if (!isset(firmListingStatuses()[$filterStatus]) && $filterStatus !== 'all') {
    $filterStatus = 'pending';
}
$filterCity = trim((string)($_GET['city'] ?? ''));
$rows = array_values(array_filter(firmListingsAll(), static function (array $r) use ($filterStatus, $filterCity): bool {
    if ($filterStatus !== 'all' && ($r['status'] ?? '') !== $filterStatus) {
        return false;
    }
    return $filterCity === '' || citySlug((string)($r['city'] ?? '')) === citySlug($filterCity);
}));
usort($rows, static fn(array $a, array $b): int => strcasecmp((string)$a['city'], (string)$b['city']) ?: strcasecmp((string)$a['name'], (string)$b['name']));
$cities = [];
foreach (firmListingsAll() as $r) {
    $cities[(string)$r['city']] = true;
}
ksort($cities);
$editRow = isset($_GET['edit']) ? firmListingById((int)$_GET['edit']) : null;
$listQuery = '?status=' . rawurlencode($filterStatus) . ($filterCity !== '' ? '&city=' . rawurlencode($filterCity) : '');

require __DIR__ . '/partials/layout-start.php';
?>
<div class="main-wrap admin-wrap">
    <?php require __DIR__ . '/partials/admin-sidebar.php'; ?>
    <main class="content">
        <div class="breadcrumb"><a href="/dashboard.php">Admin</a> › Imenik firmi</div>
        <h2 style="font-size:18px;margin-bottom:12px;">Imenik firmi (servisi i prodavnice)</h2>

        <div class="stats-grid" style="margin-bottom:12px;">
            <?php foreach (firmListingStatuses() as $key => $label): ?>
                <a class="stat-card" href="<?= h($self . '?status=' . $key) ?>" style="text-decoration:none;color:inherit;"><div class="label"><?= h($label) ?></div><div class="value"><?= (int)($counts[$key] ?? 0) ?></div></a>
            <?php endforeach; ?>
            <div class="stat-card"><div class="label">Otvoreni zahtevi</div><div class="value"><?= count($requests) ?></div></div>
        </div>

        <?php if ($editRow !== null): ?>
            <form method="post" class="form-card" style="padding:16px;margin-bottom:14px;display:grid;gap:8px;max-width:640px;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
                <input type="hidden" name="back" value="<?= h($listQuery) ?>">
                <h3 style="margin:0;font-size:16px;">Izmena: <?= h((string)$editRow['name']) ?></h3>
                <?php foreach (['name' => 'Naziv', 'city' => 'Grad', 'address' => 'Adresa', 'phone' => 'Telefon', 'website' => 'Sajt (https://…)', 'opening_hours' => 'Radno vreme'] as $f => $l): ?>
                    <label style="display:grid;gap:4px;font-size:13px;"><?= h($l) ?><input name="<?= h($f) ?>" value="<?= h((string)($editRow[$f] ?? '')) ?>"></label>
                <?php endforeach; ?>
                <label style="display:grid;gap:4px;font-size:13px;">Tip
                    <select name="kind">
                        <?php foreach (['service', 'shop', 'both'] as $k): ?>
                            <option value="<?= $k ?>" <?= ($editRow['kind'] ?? '') === $k ? 'selected' : '' ?>><?= h(firmListingKindLabel($k)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div style="display:flex;gap:8px;"><button class="btn" style="background:var(--kp-green);color:#fff;">Sačuvaj</button><a class="btn" href="<?= h($self . $listQuery) ?>">Otkaži</a></div>
            </form>
        <?php endif; ?>

        <div class="form-card" style="padding:16px;margin-bottom:14px;">
            <h3 style="margin:0 0 8px;font-size:16px;">Uvoz sa OpenStreetMap-a (grad po grad)</h3>
            <p style="margin:0 0 10px;color:var(--text-muted);font-size:14px;line-height:1.45;">
                Uvozi prodavnice telefona i servise telefona sa javne mape (licenca ODbL, navod je na sajtu).
                Nove firme <strong>čekaju tvoje odobrenje</strong>. Dnevni automatski uvoz: cron sa
                <code>php tools/import_firms_city.php --next --apply</code>.
                Gradovi: uvezeno <?= count($state['done']) ?> od <?= count($queue) ?>.
            </p>
            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                <?php if ($nextCity !== null): ?>
                    <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="import_next"><button class="btn" style="background:var(--kp-green);color:#fff;">Uvezi sledeći grad: <?= h($nextCity) ?></button></form>
                <?php endif; ?>
                <form method="post" style="display:flex;gap:6px;align-items:center;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="import_city">
                    <select name="city">
                        <?php foreach ($queue as $c): ?>
                            <option value="<?= h($c) ?>"><?= h($c) ?><?= isset($state['done'][$c]) ? ' ✓' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn">Uvezi (ponovo) grad</button>
                </form>
            </div>
            <?php if ($state['done'] !== []): ?>
                <details style="margin-top:10px;">
                    <summary style="cursor:pointer;font-size:14px;">Uvezeni gradovi</summary>
                    <table class="table" style="margin-top:6px;font-size:13px;">
                        <thead><tr><th>Grad</th><th>Kada</th><th>Na mapi</th><th>Telefoni</th><th>Novih</th><th>Već postoji</th></tr></thead>
                        <tbody>
                            <?php foreach (array_reverse($state['done'], true) as $c => $d): ?>
                                <tr><td><a href="<?= h($self . '?status=all&city=' . rawurlencode((string)$c)) ?>"><?= h((string)$c) ?></a></td><td><?= h((string)($d['at'] ?? '')) ?></td><td><?= (int)($d['found'] ?? 0) ?></td><td><?= (int)($d['relevant'] ?? 0) ?></td><td><?= (int)($d['added'] ?? 0) ?></td><td><?= (int)($d['duplicates'] ?? 0) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
            <?php endif; ?>
        </div>

        <div class="form-card" style="padding:16px;margin-bottom:14px;display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));">
            <form method="post" style="display:grid;gap:6px;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add">
                <h3 style="margin:0;font-size:16px;">Dodaj firmu ručno</h3>
                <input name="name" placeholder="Naziv *" required>
                <input name="city" placeholder="Grad *" required list="firm-cities">
                <select name="kind"><option value="service">Servis telefona</option><option value="shop">Prodavnica telefona</option><option value="both">Prodaja i servis</option></select>
                <input name="address" placeholder="Adresa">
                <input name="phone" placeholder="Telefon">
                <input name="website" placeholder="Sajt https://…">
                <input name="opening_hours" placeholder="Radno vreme">
                <button class="btn" style="background:var(--kp-green);color:#fff;">Dodaj (odmah javno)</button>
                <datalist id="firm-cities"><?php foreach ($queue as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist>
            </form>
            <form method="post" enctype="multipart/form-data" style="display:grid;gap:6px;align-content:start;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="csv">
                <h3 style="margin:0;font-size:16px;">Uvoz CSV spiska</h3>
                <p style="margin:0;font-size:13px;color:var(--text-muted);">Kolone: <code>naziv,grad,tip,adresa,telefon,sajt</code> (tip: servis / prodavnica / oba). Zarez ili tačka-zarez. Koristi samo spisak koji imaš pravo da objaviš.</p>
                <input type="file" name="csv" accept=".csv,text/csv" required>
                <button class="btn">Uvezi CSV (čeka odobrenje)</button>
            </form>
        </div>

        <?php if ($requests !== []): ?>
            <div class="form-card" id="zahtevi" style="padding:16px;margin-bottom:14px;">
                <h3 style="margin:0 0 8px;font-size:16px;">Zahtevi (<?= count($requests) ?>)</h3>
                <table class="table" style="font-size:13px;">
                    <thead><tr><th>Firma</th><th>Zahtev</th><th>Detalji</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($requests as $rq): $l = $rq['listing']; $q = $rq['request']; ?>
                            <tr>
                                <td><strong><?= h((string)$l['name']) ?></strong><br><span style="color:var(--text-muted);"><?= h((string)$l['city']) ?></span></td>
                                <td><?= ($q['type'] ?? '') === 'claim' ? 'Preuzimanje profila' : 'Uklanjanje / netačno' ?><br><span style="color:var(--text-muted);"><?= h((string)($q['at'] ?? '')) ?></span></td>
                                <td>
                                    <?php if (!empty($q['username'])): ?>Nalog: <a href="/admin_users.php?q=<?= h(rawurlencode((string)$q['username'])) ?>"><?= h((string)$q['username']) ?></a><br><?php endif; ?>
                                    <?php if (!empty($q['reason'])): ?>Razlog: <?= h((string)$q['reason']) ?><br><?php endif; ?>
                                    <?php if (!empty($q['contact'])): ?>Kontakt: <?= h((string)$q['contact']) ?><br><?php endif; ?>
                                    <?= h((string)($q['message'] ?? '')) ?>
                                </td>
                                <td style="white-space:nowrap;">
                                    <form method="post" style="display:inline;"><?= csrfField() ?><input type="hidden" name="action" value="request"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="index" value="<?= (int)$rq['index'] ?>"><input type="hidden" name="decision" value="approve"><button class="btn" style="padding:4px 8px;"><?= ($q['type'] ?? '') === 'claim' ? 'Potvrdi' : 'Obriši zapis' ?></button></form>
                                    <form method="post" style="display:inline;"><?= csrfField() ?><input type="hidden" name="action" value="request"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="index" value="<?= (int)$rq['index'] ?>"><input type="hidden" name="decision" value="reject"><button class="btn" style="padding:4px 8px;background:#fff;"><?= ($q['type'] ?? '') === 'claim' ? 'Odbij' : 'Vrati na sajt' ?></button></form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p style="margin:8px 0 0;font-size:12px;color:var(--text-muted);">Preuzimanje: posle potvrde zapis se sklanja, a firmu prikazuje nalog korisnika (proveri u Korisnici da je firma verifikovana i da ima grad).</p>
            </div>
        <?php endif; ?>

        <div class="form-card" style="padding:16px;">
            <form method="get" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px;">
                <select name="status">
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Svi statusi</option>
                    <?php foreach (firmListingStatuses() as $key => $label): ?>
                        <option value="<?= h($key) ?>" <?= $filterStatus === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="city">
                    <option value="">Svi gradovi</option>
                    <?php foreach (array_keys($cities) as $c): ?>
                        <option value="<?= h($c) ?>" <?= $filterCity === $c ? 'selected' : '' ?>><?= h($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn">Prikaži</button>
                <span style="color:var(--text-muted);font-size:13px;"><?= count($rows) ?> firmi</span>
            </form>

            <?php if ($rows === []): ?>
                <p style="color:var(--text-muted);margin:0;">Nema firmi za ovaj filter.</p>
            <?php else: ?>
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="bulk">
                    <input type="hidden" name="back" value="<?= h($listQuery) ?>">
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
                        <label style="font-size:13px;display:inline-flex;gap:4px;align-items:center;"><input type="checkbox" onclick="document.querySelectorAll('[data-firm-cb]').forEach(function(c){c.checked=this.checked}.bind(this))"> sve</label>
                        <button class="btn" name="to" value="approved" style="background:var(--kp-green);color:#fff;padding:4px 10px;">Odobri</button>
                        <button class="btn" name="to" value="hidden" style="padding:4px 10px;">Sakrij</button>
                        <button class="btn" name="to" value="pending" style="padding:4px 10px;">Vrati na čekanje</button>
                        <button class="btn" name="to" value="delete" style="padding:4px 10px;background:#c62828;color:#fff;" onclick="return confirm('Trajno obrisati izabrane?');">Obriši</button>
                    </div>
                    <div style="overflow:auto;">
                        <table class="table" style="font-size:13px;margin:0;">
                            <thead><tr><th></th><th>Naziv</th><th>Tip</th><th>Grad</th><th>Adresa</th><th>Telefon</th><th>Sajt / mapa</th><th>Izvor</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach (array_slice($rows, 0, 500) as $r): ?>
                                    <?php $map = firmListingMapUrl($r); ?>
                                    <tr>
                                        <td><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>" data-firm-cb></td>
                                        <td><strong><?= h((string)$r['name']) ?></strong></td>
                                        <td><?= h(firmListingKindLabel((string)$r['kind'])) ?></td>
                                        <td><?= h((string)$r['city']) ?></td>
                                        <td><?= h((string)$r['address']) ?></td>
                                        <td><?= h((string)$r['phone']) ?></td>
                                        <td>
                                            <?php if (trim((string)$r['website']) !== ''): ?><a href="<?= h((string)$r['website']) ?>" target="_blank" rel="noopener nofollow">sajt</a><?php endif; ?>
                                            <?php if ($map !== ''): ?> <a href="<?= h($map) ?>" target="_blank" rel="noopener">mapa</a><?php endif; ?>
                                        </td>
                                        <td><?= h((string)($r['source'] ?? '')) ?></td>
                                        <td><?= h(firmListingStatuses()[(string)($r['status'] ?? '')] ?? (string)($r['status'] ?? '')) ?></td>
                                        <td><a href="<?= h($self . $listQuery . '&edit=' . (int)$r['id']) ?>">izmeni</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
