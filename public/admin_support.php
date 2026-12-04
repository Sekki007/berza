<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('/admin_support.php');
    $uid = (int)($_POST['user_id'] ?? 0);
    $action = trim((string)($_POST['action'] ?? 'reply'));
    if ($uid > 0 && $action === 'reply') {
        $text = trim((string)($_POST['text'] ?? ''));
        if ($text !== '') {
            appendSupportMessage($uid, 'admin', $text);
            setFlash('success', 'Odgovor je poslat korisniku (push + obaveštenje).');
        }
    } elseif ($uid > 0 && $action === 'toggle_status') {
        $next = trim((string)($_POST['status'] ?? 'closed'));
        setSupportThreadStatus($uid, $next);
        setFlash('success', $next === 'closed' ? 'Tiket je zatvoren.' : 'Tiket je ponovo otvoren.');
    }
    header('Location: /admin_support.php?user_id=' . $uid);
    exit;
}

$threads = getSupportThreads();
$selectedUserId = (int)($_GET['user_id'] ?? ($threads[0]['user_id'] ?? 0));
$selectedThread = $selectedUserId > 0 ? getSupportThreadForUser($selectedUserId) : null;
if ($selectedUserId > 0) {
    markSupportThreadRead($selectedUserId, 'admin');
    $threads = getSupportThreads();
    $selectedThread = getSupportThreadForUser($selectedUserId);
}

$pageTitle = 'Podrška (Live Chat) — Admin';
$adminPage = 'support';
$showSearch = false;
require __DIR__ . '/partials/layout-start.php';
?>
<div class="main-wrap">
    <?php require __DIR__ . '/partials/admin-sidebar.php'; ?>
    <main class="content">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px;flex-wrap:wrap;">
            <div>
                <h1 style="margin:0;">💬 Live Chat Podrška</h1>
                <p style="margin:4px 0 0;color:#64748b;">Poruke korisnika iz aplikacije — odgovori stižu direktno u app + push notifikacijom.</p>
            </div>
            <a href="/admin_support.php?user_id=<?= (int)$selectedUserId ?>" class="btn btn-outline">↻ Osveži</a>
        </div>

        <div style="display:grid;grid-template-columns:280px 1fr;gap:16px;align-items:start;">
            <div class="form-card" style="padding:10px;max-height:72vh;overflow-y:auto;">
                <?php if ($threads === []): ?>
                    <p style="color:#64748b;margin:8px;">Još nema poruka podrške.</p>
                <?php else: ?>
                    <?php foreach ($threads as $t): ?>
                        <?php
                        $tid = (int)($t['user_id'] ?? 0);
                        $unread = (int)($t['unread_for_admin'] ?? 0);
                        $active = $tid === $selectedUserId;
                        ?>
                        <a href="/admin_support.php?user_id=<?= $tid ?>" style="display:block;padding:10px;border-radius:10px;text-decoration:none;margin-bottom:6px;border:1px solid <?= $active ? '#16a34a' : '#e2e8f0' ?>;background:<?= $active ? '#f0fdf4' : '#ffffff' ?>;color:#0f172a;">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <strong style="font-size:14px;"><?= h((string)($t['user_name'] ?? 'Korisnik')) ?></strong>
                                <?php if ($unread > 0): ?>
                                    <span style="background:#16a34a;color:#fff;font-size:11px;font-weight:700;padding:2px 7px;border-radius:99px;"><?= $unread ?></span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size:12px;color:#475569;margin-top:2px;"><?= h((string)($t['topic'] ?? 'Opšta podrška')) ?></div>
                            <div style="font-size:11px;color:#94a3b8;margin-top:2px;"><?= h((string)($t['updated_at'] ?? '')) ?></div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="form-card" style="padding:16px;">
                <?php if (!$selectedThread || $selectedUserId <= 0): ?>
                    <p style="color:#64748b;margin:0;">Izaberi razgovor sa leve strane.</p>
                <?php else: ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;border-bottom:1px solid #e2e8f0;padding-bottom:10px;margin-bottom:12px;flex-wrap:wrap;">
                        <div>
                            <strong style="font-size:16px;"><?= h((string)($selectedThread['user_name'] ?? '')) ?></strong>
                            <span style="font-size:12px;color:#64748b;margin-left:8px;">
                                <?= h((string)($selectedThread['topic'] ?? '')) ?>
                                <?= !empty($selectedThread['user_phone']) ? ' · ' . h((string)$selectedThread['user_phone']) : '' ?>
                                <?= !empty($selectedThread['user_email']) ? ' · ' . h((string)$selectedThread['user_email']) : '' ?>
                            </span>
                        </div>
                        <form method="POST" action="/admin_support.php" style="margin:0;">
                            <?= csrfField() ?>
                            <input type="hidden" name="user_id" value="<?= $selectedUserId ?>">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="status" value="<?= ($selectedThread['status'] ?? 'open') === 'closed' ? 'open' : 'closed' ?>">
                            <button type="submit" class="btn btn-outline" style="padding:6px 10px;font-size:12px;">
                                <?= ($selectedThread['status'] ?? 'open') === 'closed' ? 'Otvori ponovo' : 'Zatvori tiket' ?>
                            </button>
                        </form>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:8px;max-height:46vh;overflow-y:auto;padding:8px 4px;margin-bottom:12px;">
                        <?php foreach (($selectedThread['messages'] ?? []) as $m): ?>
                            <?php $isAdmin = ($m['sender'] ?? 'user') === 'admin'; ?>
                            <div style="align-self:<?= $isAdmin ? 'flex-end' : 'flex-start' ?>;max-width:78%;padding:10px 12px;border-radius:12px;background:<?= $isAdmin ? '#16a34a' : '#f1f5f9' ?>;color:<?= $isAdmin ? '#ffffff' : '#0f172a' ?>;">
                                <div style="font-size:13.5px;white-space:pre-wrap;"><?= h((string)($m['text'] ?? '')) ?></div>
                                <div style="font-size:10.5px;opacity:0.75;margin-top:4px;"><?= h((string)($m['created_at'] ?? '')) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form method="POST" action="/admin_support.php" style="display:flex;gap:8px;align-items:flex-end;">
                        <?= csrfField() ?>
                        <input type="hidden" name="user_id" value="<?= $selectedUserId ?>">
                        <input type="hidden" name="action" value="reply">
                        <textarea name="text" rows="2" required placeholder="Napiši odgovor korisniku…" style="flex:1;padding:10px;border:1px solid #cbd5e1;border-radius:10px;font-family:inherit;"></textarea>
                        <button type="submit" class="btn btn-primary">Pošalji odgovor</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
