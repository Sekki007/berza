<?php

declare(strict_types=1);

/**
 * Dijagnostika Instagram bota. Ne ispisuje token ni app secret.
 *
 *   php tools/instagram_bot_check.php          # podešavanja, log, razgovori, provera kod Mete
 *   php tools/instagram_bot_check.php --ai     # + probni AI odgovor (troši 1 poziv)
 */

define('KT_SKIP_BACKGROUND', true);
require_once dirname(__DIR__) . '/config/bootstrap.php';

$ok = static fn(bool $v): string => $v ? 'DA' : 'NE  <-- problem';
$problems = [];

echo "=== 1. Podešavanja\n";
$s = igBotSettings(true);
$token = trim((string)$s['access_token']);
$tokenType = $token === '' ? '(nema)' : (str_starts_with($token, 'EAA') ? 'EAA… (Unified/Facebook)' : (str_starts_with($token, 'IGAA') ? 'IGAA… (Instagram login)' : 'nepoznat početak: ' . substr($token, 0, 3) . '…'));
echo 'Bot uključen:        ' . $ok(!empty($s['enabled'])) . "\n";
echo 'Token:               ' . $tokenType . ', dužina ' . strlen($token) . "\n";
echo 'App secret unet:     ' . $ok(trim((string)$s['app_secret']) !== '') . ' (dužina ' . strlen(trim((string)$s['app_secret'])) . "; App secret iz App settings → Basic ima 32 znaka)\n";
echo 'OpenAI ključ:        ' . $ok(phoneCatalogAiApiKey() !== '') . ' · model ' . phoneCatalogAiModelName() . "\n";
echo 'Režim / API:         ' . igBotApiMode() . ' · ' . igBotApiBase() . "\n";
echo 'ID Instagram naloga: ' . (trim((string)($s['ig_account_id'] ?? '')) !== '' ? $s['ig_account_id'] : (igBotApiMode() === 'facebook' ? '(nepoznat)  <-- za Unified slanje je obavezan' : '(nepoznat, za Instagram login nije obavezan)')) . "\n";
echo 'Webhook URL:         ' . absoluteUrl('/api/instagram-webhook.php') . "\n";
echo 'Bot spreman:         ' . $ok(igBotReady()) . "\n";
if (empty($s['enabled'])) { $problems[] = 'Bot nije uključen (admin → „Bot uključen“).'; }
if ($token === '') { $problems[] = 'Nema tokena.'; }
if (trim((string)$s['app_secret']) === '') { $problems[] = 'Nema app secret-a.'; }
if (phoneCatalogAiApiKey() === '') { $problems[] = 'Nema OpenAI ključa (admin → Katalog telefona → AI).'; }
if (igBotApiMode() === 'facebook' && trim((string)($s['ig_account_id'] ?? '')) === '') { $problems[] = 'Nepoznat ID Instagram naloga (admin → „Pronađi ID naloga“ ili upiši ručno).'; }

echo "\n=== 2. Webhook zahtevi (poslednjih 10)\n";
$log = array_slice(igBotWebhookLog(), 0, 10);
if ($log === []) {
    echo "Nijedan zahtev nije stigao od Mete.  <-- problem\n";
    $problems[] = 'Meta ne šalje ništa na webhook: proveri Callback URL, polje „messages“ i pretplatu naloga (subscribed_apps).';
}
$postSeen = false;
foreach ($log as $w) {
    if (($w['method'] ?? '') === 'GET') {
        echo $w['at'] . ' GET provera, verify token ' . (!empty($w['verify_token_ok']) ? 'OK' : 'NE') . "\n";
        continue;
    }
    $postSeen = true;
    echo $w['at'] . ' POST ' . (int)($w['body_length'] ?? 0) . ' B, potpis: '
        . (empty($w['signature_present']) ? 'NEMA ZAGLAVLJA' : (!empty($w['signature_ok']) ? 'OK' : 'NE POKLAPA SE'))
        . ', object=' . ($w['object'] ?? '') . ', nalog=' . implode(',', (array)($w['entry_ids'] ?? []))
        . ', ključevi=' . implode(',', (array)($w['entry_keys'] ?? []))
        . ', događaja=' . (int)($w['events'] ?? 0) . "\n";
    if (!empty($w['signature_present']) && empty($w['signature_ok'])) {
        $problems[] = 'Potpis se ne poklapa: u adminu nije pravi App secret (Unified: App settings → Basic → App secret).';
    }
    if (!empty($w['signature_ok']) && (int)($w['events'] ?? 0) === 0) {
        $problems[] = in_array('0', (array)($w['entry_ids'] ?? []), true)
            ? 'Stigla je samo PROBNA poruka iz Meta panela (nalog=0). Prave poruke ne stižu: vidi „Temporary limitation for messaging webhooks“ (docs/instagram-bot.md) i uključi rezervnu proveru (tools/instagram_poll.php).'
            : 'Stiže POST bez prepoznate poruke (ključevi: ' . implode(',', (array)($w['entry_keys'] ?? [])) . ').';
    }
}
if ($log !== [] && !$postSeen) {
    $problems[] = 'Bila je samo GET provera; poruke (POST) ne stižu: pretplati nalog (subscribed_apps) i uključi polje „messages“; pošiljalac mora biti tester dok je app u Development režimu.';
}

echo "\n=== 3. Razgovori (poslednjih 5)\n";
$conv = igBotConversations();
$threads = $conv['threads'];
uasort($threads, static fn($a, $b) => strcmp((string)($b['updated_at'] ?? ''), (string)($a['updated_at'] ?? '')));
if ($threads === []) {
    echo "Nema razgovora.\n";
}
foreach (array_slice($threads, 0, 5, true) as $sender => $t) {
    $last = end($t['messages']);
    echo ($t['updated_at'] ?? '') . ' korisnik …' . substr((string)$sender, -5) . ': ' . count($t['messages']) . ' poruka'
        . (!empty($t['handoff_until']) && strtotime((string)$t['handoff_until']) > time() ? ', ČEKA TEBE (bot ćuti)' : '')
        . (!empty($t['last_error']) ? ', GREŠKA SLANJA: ' . $t['last_error'] : '') . "\n";
    if (!empty($t['last_error'])) {
        $problems[] = 'Slanje odgovora ne uspeva: ' . $t['last_error'];
    }
}
echo 'AI odgovora danas: ' . (int)($conv['daily'][date('Y-m-d')] ?? 0) . ' / ' . (int)$s['daily_limit'] . "\n";

echo "\n=== 4. Provera kod Mete (samo čitanje)\n";
if ($token !== '' && igBotApiMode() === 'facebook') {
    $acc = igBotFetchAssignedAccounts();
    echo 'Nalozi dodeljeni tokenu: ' . (!empty($acc['ok']) ? (implode(', ', $acc['ids'] ?? []) ?: '(prazno)') : 'GREŠKA ' . ($acc['error'] ?? '')) . "\n";
    if (!empty($acc['ok']) && !empty($acc['ids']) && trim((string)($s['ig_account_id'] ?? '')) !== '' && !in_array((string)$s['ig_account_id'], $acc['ids'], true)) {
        $problems[] = 'Sačuvani ID naloga (' . $s['ig_account_id'] . ') nije među nalozima tokena (' . implode(', ', $acc['ids']) . ').';
    }
    $igId = trim((string)($s['ig_account_id'] ?? ''));
    if ($igId !== '' && function_exists('curl_init')) {
        $ch = curl_init(igBotApiBase() . '/' . rawurlencode($igId) . '/subscribed_apps?' . http_build_query(['access_token' => $token]));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $json = is_string($resp) ? json_decode($resp, true) : null;
        if ($code === 200 && is_array($json)) {
            $fields = [];
            foreach ((array)($json['data'] ?? []) as $app) {
                foreach ((array)($app['subscribed_fields'] ?? []) as $f) {
                    $fields[] = is_array($f) ? (string)($f['name'] ?? '') : (string)$f;
                }
            }
            echo 'Pretplata naloga (subscribed_apps): ' . ((($json['data'] ?? []) === []) ? "nema pretplate  <-- problem\n" : 'aplikacija pretplaćena, polja: ' . (implode(', ', array_filter($fields)) ?: '(nisu navedena)') . "\n");
            if (($json['data'] ?? []) === []) {
                $problems[] = 'Nalog nije pretplaćen na aplikaciju: admin → „Pretplati nalog na poruke“.';
            } elseif ($fields !== [] && !in_array('messages', $fields, true)) {
                $problems[] = 'Nalog je pretplaćen, ali ne na polje „messages“: klikni „Pretplati nalog na poruke“.';
            }
        } else {
            $msg = is_array($json) ? (string)($json['error']['message'] ?? '') : '';
            echo 'Pretplata naloga: GREŠKA HTTP ' . $code . ($msg !== '' ? ' ' . mb_substr($msg, 0, 200) : '') . "\n";
            $problems[] = 'Meta odbija proveru pretplate (HTTP ' . $code . ($msg !== '' ? ': ' . mb_substr($msg, 0, 120) : '') . ').';
        }
    }
} elseif ($token !== '') {
    echo "Instagram login token: provera pretplate se radi u Meta panelu.\n";
}

if (in_array('--ai', $argv, true)) {
    echo "\n=== 5. Probni AI odgovor\n";
    $g = igBotGenerateReply('Koliko vredi iPhone 13?');
    echo !empty($g['ok']) ? 'OK: ' . mb_substr($g['reply'], 0, 200) . "\n" : 'GREŠKA: ' . ($g['error'] ?? '') . "\n";
    if (empty($g['ok'])) {
        $problems[] = 'AI ne odgovara: ' . ($g['error'] ?? '');
    }
}

echo "\n=== 6. Rezervna provera razgovora (Conversations API)\n";
$poll = readJsonFile(igBotPollStateFilename());
echo !empty($poll['initialized_at']) ? 'uključena od ' . $poll['initialized_at'] . ', poslednje pokretanje ' . ($poll['last_run'] ?? '?') . "\n" : "nije pokrenuta (cron: php tools/instagram_poll.php svaki minut)\n";

echo "\n=== ZAKLJUČAK\n";
if ($problems === []) {
    echo "Nije nađen problem u podešavanjima. Pošalji test DM sa naloga testera pa pokreni ponovo.\n";
} else {
    foreach (array_unique($problems) as $i => $p) {
        echo ($i + 1) . '. ' . $p . "\n";
    }
}
