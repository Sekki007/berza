<?php

declare(strict_types=1);

/**
 * Zahtev za firmu iz javnog imenika:
 *   ?id=12&tip=preuzmi  — vlasnik preuzima profil (mora biti prijavljen)
 *   ?id=12&tip=ukloni   — netačni podaci / uklanjanje (zapis se odmah sakriva)
 */

require_once dirname(__DIR__) . '/config/bootstrap.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$tip = (string)($_GET['tip'] ?? $_POST['tip'] ?? '');
if (!in_array($tip, ['preuzmi', 'ukloni'], true)) {
    $tip = 'ukloni';
}
$listing = $id > 0 ? firmListingById($id) : null;
if ($listing === null || !in_array((string)($listing['status'] ?? ''), ['approved', 'pending', 'removal_requested'], true)) {
    renderPublicStatusPage(404, 'Firma nije pronađena', 'Zapis ne postoji ili je već uklonjen.', [
        ['href' => '/servisi', 'label' => 'Imenik firmi'],
    ]);
    exit;
}

$cityUrl = directoryCityUrl((string)$listing['city']);
$selfUrl = '/firma_zahtev.php?id=' . $id . '&tip=' . $tip;
$isClaim = $tip === 'preuzmi';
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf($selfUrl);
    if (trim((string)($_POST['website_url'] ?? '')) !== '') {
        // Skriveno polje za botove.
        header('Location: ' . $cityUrl);
        exit;
    }
    $message = trim((string)($_POST['message'] ?? ''));
    $contact = trim((string)($_POST['contact'] ?? ''));
    if ($isClaim) {
        if (!$user) {
            header('Location: /prijava?next=' . rawurlencode($selfUrl));
            exit;
        }
        firmListingAddRequest($id, 'claim', [
            'user_id' => (int)$user['id'],
            'username' => (string)($user['username'] ?? ''),
            'contact' => $contact,
            'message' => $message,
        ]);
        setFlash('success', 'Zahtev je poslat. Kada ga potvrdimo, firma će se prikazivati preko tvog naloga (logo, opis, oglasi). Proveri da je u nalogu podešena firma i grad.');
    } else {
        $reason = (string)($_POST['reason'] ?? 'other');
        firmListingAddRequest($id, 'remove', [
            'reason' => in_array($reason, ['closed', 'wrong', 'owner', 'other'], true) ? $reason : 'other',
            'contact' => $contact,
            'message' => $message,
            'user_id' => $user ? (int)$user['id'] : null,
        ]);
        setFlash('success', 'Hvala. Zapis je odmah sklonjen sa sajta dok ga ne pregledamo.');
    }
    header('Location: ' . $cityUrl);
    exit;
}

$pageTitle = ($isClaim ? 'Preuzmi profil firme' : 'Prijavi netačne podatke') . ' — ' . seoSiteName();
$robotsMeta = 'noindex,nofollow';
require __DIR__ . '/partials/layout-start.php';
?>
<div class="main-wrap">
    <main class="content">
        <div class="breadcrumb"><a href="/servisi">Firme</a> › <a href="<?= h($cityUrl) ?>"><?= h((string)$listing['city']) ?></a> › <?= $isClaim ? 'Preuzmi profil' : 'Netačno / ukloni' ?></div>
        <form method="post" class="form-card" style="max-width:640px;display:grid;gap:12px;">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <input type="hidden" name="tip" value="<?= h($tip) ?>">
            <div style="position:absolute;left:-9999px;" aria-hidden="true"><input name="website_url" tabindex="-1" autocomplete="off"></div>

            <h1 style="font-size:20px;margin:0;"><?= $isClaim ? 'Ovo je moja firma' : 'Netačni podaci ili uklanjanje' ?></h1>
            <div style="background:#f6f8f5;border:1px solid var(--border);border-radius:10px;padding:10px 12px;">
                <strong><?= h((string)$listing['name']) ?></strong><br>
                <span style="color:var(--text-muted);font-size:14px;"><?= h(firmListingKindLabel((string)$listing['kind'])) ?> · <?= h(trim((string)$listing['address'] . ', ' . (string)$listing['city'], ', ')) ?></span>
            </div>

            <?php if ($isClaim): ?>
                <?php if (!$user): ?>
                    <p>Da bi preuzeo profil, prvo se <a href="/registracija?next=<?= h(rawurlencode($selfUrl)) ?>">registruj kao firma</a> ili se <a href="/prijava?next=<?= h(rawurlencode($selfUrl)) ?>">prijavi</a>. Posle toga se vrati na ovu stranicu.</p>
                <?php else: ?>
                    <p class="form-hint" style="margin:0;">Posle potvrde, umesto ovog zapisa prikazuje se tvoja firma sa nalogom: logo, opis, radno vreme, oglasi i ocene. Besplatno.</p>
                    <label style="display:grid;gap:4px;">Kontakt telefon ili email za proveru
                        <input name="contact" maxlength="120" value="<?= h((string)($user['phone'] ?? '')) ?>" required>
                    </label>
                    <label style="display:grid;gap:4px;">Napomena (npr. PIB, tačna adresa)
                        <textarea name="message" rows="3" maxlength="600"></textarea>
                    </label>
                    <button type="submit" class="btn" style="background:var(--kp-green);color:#fff;">Pošalji zahtev</button>
                <?php endif; ?>
            <?php else: ?>
                <label style="display:grid;gap:4px;">Razlog
                    <select name="reason">
                        <option value="wrong">Podaci nisu tačni</option>
                        <option value="closed">Firma više ne radi</option>
                        <option value="owner">Vlasnik sam i ne želim da se prikazuje</option>
                        <option value="other">Drugo</option>
                    </select>
                </label>
                <label style="display:grid;gap:4px;">Šta treba ispraviti (opciono)
                    <textarea name="message" rows="3" maxlength="600"></textarea>
                </label>
                <label style="display:grid;gap:4px;">Kontakt za odgovor (opciono)
                    <input name="contact" maxlength="120">
                </label>
                <p class="form-hint" style="margin:0;">Zapis se sklanja sa sajta odmah po slanju, a mi ga zatim pregledamo.</p>
                <button type="submit" class="btn">Pošalji</button>
            <?php endif; ?>
        </form>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
