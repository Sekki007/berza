<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
requireAdmin();

$pageTitle = 'Instagram bot — Admin';
$activePage = 'nalog';
$showSearch = false;
$adminPage = 'instagram';
$self = '/admin_instagram.php';
$testResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf($self);
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save') {
        igBotSaveSettings($_POST);
        setFlash('success', 'Podešavanja Instagram bota su sačuvana.');
        header('Location: ' . $self);
        exit;
    }
    if ($action === 'find_account') {
        $r = igBotFetchAssignedAccounts();
        if (!empty($r['ok']) && !empty($r['ids'])) {
            igBotSaveSettings(array_merge(igBotSettings(), ['ig_account_id' => $r['ids'][0]]));
            setFlash('success', 'ID Instagram naloga: ' . implode(', ', $r['ids']) . (count($r['ids']) > 1 ? ' (upisan prvi; promeni ako treba)' : ' (upisan)') . '.');
        } else {
            setFlash('danger', 'Nije pronađen ID naloga: ' . (string)($r['error'] ?? 'prazna lista'));
        }
        header('Location: ' . $self);
        exit;
    }
    if ($action === 'subscribe') {
        $r = igBotSubscribeAccount();
        setFlash(!empty($r['ok']) ? 'success' : 'danger', !empty($r['ok']) ? 'Instagram nalog je pretplaćen na poruke (messages). Pošalji test DM.' : 'Pretplata nije uspela: ' . (string)$r['error']);
        header('Location: ' . $self);
        exit;
    }
    if ($action === 'release') {
        igBotReleaseHandoff((string)($_POST['sender'] ?? ''));
        setFlash('success', 'Bot ponovo odgovara u tom razgovoru.');
        header('Location: ' . $self . '#razgovori');
        exit;
    }
    if ($action === 'test') {
        $msg = mb_substr(trim((string)($_POST['message'] ?? '')), 0, 500);
        if ($msg !== '') {
            if (phoneCatalogAiApiKey() === '') {
                $testResult = ['ok' => false, 'error' => 'Nema OpenAI ključa (admin → Katalog telefona → AI specifikacije).', 'message' => $msg];
            } else {
                $testResult = igBotGenerateReply($msg) + ['message' => $msg, 'context' => igBotContext($msg)];
            }
        }
    }
}

$s = igBotSettings();
$webhookUrl = absoluteUrl('/api/instagram-webhook.php');
$conv = igBotConversations();
$threads = $conv['threads'];
uasort($threads, static fn($a, $b) => strcmp((string)($b['updated_at'] ?? ''), (string)($a['updated_at'] ?? '')));
$threads = array_slice($threads, 0, 30, true);
$today = (int)($conv['daily'][date('Y-m-d')] ?? 0);

require __DIR__ . '/partials/layout-start.php';
?>
<div class="main-wrap admin-wrap">
    <?php require __DIR__ . '/partials/admin-sidebar.php'; ?>
    <main class="content">
        <div class="breadcrumb"><a href="/dashboard.php">Admin</a> › Instagram bot</div>
        <h2 style="font-size:18px;margin-bottom:12px;">Instagram bot (automatski odgovori u DM-u)</h2>

        <div class="stats-grid" style="margin-bottom:12px;">
            <div class="stat-card"><div class="label">Status</div><div class="value" style="font-size:15px;"><?= igBotReady() ? 'radi' : 'isključen / nije podešen' ?></div></div>
            <div class="stat-card"><div class="label">Odgovora danas</div><div class="value"><?= $today ?> / <?= (int)$s['daily_limit'] ?></div></div>
            <div class="stat-card"><div class="label">Razgovora</div><div class="value"><?= count($conv['threads']) ?></div></div>
            <div class="stat-card"><div class="label">Token produžen</div><div class="value" style="font-size:14px;"><?= h((string)($s['token_refreshed_at'] ?? '—')) ?><?= !empty($s['token_expires_at']) ? '<br><span style="font-size:12px;color:var(--text-muted);">važi do ' . h((string)$s['token_expires_at']) . '</span>' : '' ?></div></div>
        </div>

        <div class="form-card" style="padding:16px;margin-bottom:14px;">
            <h3 style="margin:0 0 8px;font-size:16px;">Podaci za Meta aplikaciju (Webhooks)</h3>
            <p style="margin:0 0 6px;font-size:14px;">Callback URL: <code><?= h($webhookUrl) ?></code></p>
            <p style="margin:0 0 6px;font-size:14px;">Verify token: <code><?= h((string)$s['verify_token']) ?></code></p>
            <p style="margin:0 0 6px;font-size:14px;">Režim: <strong><?= igBotApiMode() === 'facebook' ? 'Unified / Facebook login (graph.facebook.com, token EAA…)' : 'Instagram login (graph.instagram.com, token IGAA…)' ?></strong> · API: <code><?= h(igBotApiBase()) ?></code></p>
            <p style="margin:0 0 6px;font-size:14px;">ID Instagram naloga: <code><?= h((string)($s['ig_account_id'] ?? '') !== '' ? (string)$s['ig_account_id'] : '— još nije poznat') ?></code></p>
            <p style="margin:0;font-size:13px;color:var(--text-muted);">U Meta aplikaciji uključi pretplatu na polje <strong>messages</strong>. Kod Unified login-a nalog se mora i posebno pretplatiti (dugme ispod). Uputstvo: <code>docs/instagram-bot.md</code>.</p>
            <?php if (igBotApiMode() === 'facebook' && trim((string)$s['access_token']) !== ''): ?>
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;">
                    <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="find_account"><button class="btn">Pronađi ID naloga</button></form>
                    <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="subscribe"><button class="btn" style="background:var(--kp-green-dark);color:#fff;">Pretplati nalog na poruke</button></form>
                </div>
            <?php endif; ?>
        </div>

        <form method="post" class="form-card" autocomplete="off" style="padding:16px;margin-bottom:14px;display:grid;gap:10px;max-width:720px;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <h3 style="margin:0;font-size:16px;">Podešavanja</h3>
            <label style="display:inline-flex;gap:6px;align-items:center;font-size:14px;"><input type="checkbox" name="enabled" value="1" <?= !empty($s['enabled']) ? 'checked' : '' ?>> Bot uključen</label>
            <label style="display:grid;gap:4px;font-size:13px;">Instagram access token
                <input type="password" name="access_token" placeholder="<?= $s['access_token'] !== '' ? h(igBotMask((string)$s['access_token'])) . ' — ostavi prazno da zadržiš' : 'EAA… (Unified login) ili IGAA… (Instagram login)' ?>" autocomplete="new-password" spellcheck="false">
            </label>
            <?php if ($s['access_token'] !== ''): ?><label style="font-size:13px;"><input type="checkbox" name="clear_access_token" value="1"> obriši token</label><?php endif; ?>
            <label style="display:grid;gap:4px;font-size:13px;">App secret — za Unified/Facebook login: App settings → Basic → App secret; za Instagram login: Instagram app secret
                <input type="password" name="app_secret" placeholder="<?= $s['app_secret'] !== '' ? h(igBotMask((string)$s['app_secret'])) . ' — ostavi prazno da zadržiš' : '' ?>" autocomplete="new-password" spellcheck="false">
            </label>
            <?php if ($s['app_secret'] !== ''): ?><label style="font-size:13px;"><input type="checkbox" name="clear_app_secret" value="1"> obriši app secret</label><?php endif; ?>
            <label style="display:grid;gap:4px;font-size:13px;">API adresa (token EAA… automatski koristi https://graph.facebook.com/v27.0)
                <input name="api_base" value="<?= h((string)$s['api_base']) ?>" spellcheck="false">
            </label>
            <label style="display:grid;gap:4px;font-size:13px;">ID Instagram naloga (upisuje se sam iz prve poruke; za Unified login potreban za slanje)
                <input name="ig_account_id" value="<?= h((string)($s['ig_account_id'] ?? '')) ?>" inputmode="numeric" spellcheck="false">
            </label>
            <label style="display:grid;gap:4px;font-size:13px;">Dodatna uputstva za bota (ton, česta pitanja, šta da ne radi)
                <textarea name="instructions" rows="5" placeholder="npr. TOP isticanje košta 300 dinara nedeljno. Radno vreme podrške: 9–17h radnim danima."><?= h((string)$s['instructions']) ?></textarea>
            </label>
            <label style="display:grid;gap:4px;font-size:13px;">Reči posle kojih bot odmah prosleđuje tebi (zarez između)
                <input name="handoff_keywords" value="<?= h((string)$s['handoff_keywords']) ?>">
            </label>
            <label style="display:grid;gap:4px;font-size:13px;">Najviše AI odgovora dnevno
                <input type="number" name="daily_limit" min="0" max="5000" value="<?= (int)$s['daily_limit'] ?>">
            </label>
            <p style="margin:0;font-size:12px;color:var(--text-muted);">AI model i OpenAI ključ su isti kao za AI specifikacije (<?= h(phoneCatalogAiModelName()) ?>). Prosleđivanje stiže na Telegram admina.</p>
            <button class="btn" style="background:var(--kp-green-dark);color:#fff;justify-self:start;">Sačuvaj</button>
        </form>

        <form method="post" class="form-card" style="padding:16px;margin-bottom:14px;display:grid;gap:8px;max-width:720px;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="test">
            <h3 style="margin:0;font-size:16px;">Probaj bota (ništa se ne šalje na Instagram)</h3>
            <input name="message" placeholder="npr. Koliko vredi iPhone 13 128GB?" value="<?= h((string)($testResult['message'] ?? '')) ?>">
            <button class="btn" style="justify-self:start;">Pošalji test poruku</button>
            <?php if ($testResult !== null): ?>
                <div style="background:#f6f8f5;border:1px solid var(--border);border-radius:10px;padding:10px 12px;font-size:14px;white-space:pre-line;">
                    <?php if (!empty($testResult['ok'])): ?>
                        <strong>Odgovor:</strong> <?= h((string)$testResult['reply']) ?>
                        <?php if (!empty($testResult['handoff'])): ?><br><em>→ bi prosledio tebi (handoff)</em><?php endif; ?>
                    <?php else: ?>
                        <strong>Greška:</strong> <?= h((string)($testResult['error'] ?? '')) ?>
                    <?php endif; ?>
                </div>
                <?php if (!empty($testResult['context'])): ?>
                    <details><summary style="cursor:pointer;font-size:13px;">Podaci sa sajta koje je bot dobio</summary><pre style="white-space:pre-wrap;font-size:12px;"><?= h((string)$testResult['context']) ?></pre></details>
                <?php endif; ?>
            <?php endif; ?>
        </form>

        <?php $whLog = igBotWebhookLog(); ?>
        <div class="form-card" id="webhook-log" style="padding:16px;margin-bottom:14px;">
            <h3 style="margin:0 0 8px;font-size:16px;">Poslednji webhook zahtevi (dijagnostika)</h3>
            <?php if ($whLog === []): ?>
                <p style="margin:0;color:var(--text-muted);font-size:14px;">Meta još nije poslala nijedan zahtev na ovu adresu. Proveri Callback URL i da je u Meta aplikaciji uključeno polje <strong>messages</strong>.</p>
            <?php else: ?>
                <div style="overflow:auto;">
                    <table class="table" style="font-size:12px;margin:0;">
                        <thead><tr><th>Vreme</th><th>Vrsta</th><th>Potpis</th><th>object</th><th>Nalog (entry id)</th><th>Ključevi</th><th>Događaja</th><th>Tekst (80)</th></tr></thead>
                        <tbody>
                            <?php foreach ($whLog as $w): ?>
                                <tr>
                                    <td style="white-space:nowrap;"><?= h((string)($w['at'] ?? '')) ?></td>
                                    <td><?= h((string)($w['method'] ?? '')) ?><?= isset($w['body_length']) ? ' · ' . (int)$w['body_length'] . ' B' : '' ?></td>
                                    <td>
                                        <?php if (($w['method'] ?? '') === 'GET'): ?>
                                            verify token <?= !empty($w['verify_token_ok']) ? '<strong style="color:#2d7a3e;">OK</strong>' : '<strong style="color:#b71c1c;">NE</strong>' ?>
                                        <?php else: ?>
                                            <?= empty($w['signature_present']) ? '<strong style="color:#b71c1c;">nema zaglavlja</strong>' : (!empty($w['signature_ok']) ? '<strong style="color:#2d7a3e;">OK</strong>' : '<strong style="color:#b71c1c;">ne poklapa se</strong>') ?>
                                            <?= empty($w['secret_set']) ? '<br><span style="color:#b71c1c;">app secret nije unet</span>' : '' ?>
                                            <?= isset($w['bot_ready']) && empty($w['bot_ready']) ? '<br><span style="color:#b71c1c;">bot nije spreman</span>' : '' ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= h((string)($w['object'] ?? '')) ?></td>
                                    <td><?= h(implode(', ', (array)($w['entry_ids'] ?? []))) ?></td>
                                    <td><?= h(implode(', ', array_merge((array)($w['entry_keys'] ?? []), array_map(static fn($f) => 'changes:' . $f, (array)($w['change_fields'] ?? []))))) ?></td>
                                    <td><?= isset($w['events']) ? (int)$w['events'] : '' ?></td>
                                    <td><?= h((string)($w['text'] ?? '')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p style="margin:8px 0 0;font-size:12px;color:var(--text-muted);">Potpis „ne poklapa se“ = u adminu je pogrešan app secret (za Facebook/Unified login koristi se App Secret iz App settings → Basic). Događaja 0 uz ključ „changes“ ili bez „messaging“ = Meta šalje drugačiji oblik poruke.</p>
            <?php endif; ?>
        </div>

        <div class="form-card" id="razgovori" style="padding:16px;">
            <h3 style="margin:0 0 8px;font-size:16px;">Poslednji razgovori</h3>
            <?php if ($threads === []): ?>
                <p style="margin:0;color:var(--text-muted);">Još nema razgovora.</p>
            <?php else: ?>
                <?php foreach ($threads as $sender => $t): ?>
                    <?php $silent = !empty($t['handoff_until']) && strtotime((string)$t['handoff_until']) > time(); ?>
                    <details style="border-top:1px solid var(--border-light);padding:8px 0;">
                        <summary style="cursor:pointer;font-size:14px;">
                            <?= h((string)($t['updated_at'] ?? '')) ?> · korisnik <?= h(substr((string)$sender, -6)) ?>
                            <?php if ($silent): ?><strong style="color:#b71c1c;"> · čeka tebe</strong><?php endif; ?>
                            <?php if (!empty($t['last_error'])): ?><span style="color:#b71c1c;"> · greška slanja</span><?php endif; ?>
                        </summary>
                        <div style="display:grid;gap:6px;margin-top:8px;font-size:14px;">
                            <?php foreach ((array)($t['messages'] ?? []) as $m): ?>
                                <div style="<?= ($m['role'] ?? '') === 'bot' ? 'background:#eaf5ec;margin-left:24px;' : 'background:#f2f2f2;margin-right:24px;' ?>border-radius:10px;padding:6px 10px;white-space:pre-line;"><?= h((string)($m['text'] ?? '')) ?></div>
                            <?php endforeach; ?>
                            <?php if (!empty($t['last_error'])): ?><div style="color:#b71c1c;font-size:12px;"><?= h((string)$t['last_error']) ?></div><?php endif; ?>
                            <?php if ($silent): ?>
                                <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="release"><input type="hidden" name="sender" value="<?= h((string)$sender) ?>"><button class="btn" style="padding:4px 10px;">Vrati botu</button></form>
                            <?php endif; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php require __DIR__ . '/partials/layout-end.php'; ?>
