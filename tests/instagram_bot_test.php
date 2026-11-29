<?php

declare(strict_types=1);

/**
 * Instagram bot: potpis, parsiranje, prepoznavanje modela, odgovori, prosleđivanje.
 * OpenAI i Instagram se ne pozivaju (lažni odgovori).
 * Pokretanje: php tests/instagram_bot_test.php
 */

define('KT_SKIP_BACKGROUND', true);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['HTTPS'] = '';

$dataDir = dirname(__DIR__) . '/data';
$restore = [];
foreach (['instagram_bot.json', 'instagram_conversations.json', 'instagram_webhook_log.json', 'instagram_poll_state.json'] as $f) {
    $restore[$dataDir . '/' . $f] = is_file($dataDir . '/' . $f) ? (string)file_get_contents($dataDir . '/' . $f) : null;
}
register_shutdown_function(static function () use ($restore): void {
    foreach ($restore as $path => $c) {
        if ($c === null) {
            if (is_file($path)) {
                unlink($path);
            }
        } else {
            file_put_contents($path, $c);
        }
    }
});

require_once dirname(__DIR__) . '/config/bootstrap.php';

$failed = 0;
function check(bool $ok, string $message): void
{
    global $failed;
    echo ($ok ? 'OK  ' : 'FAIL ') . $message . "\n";
    if (!$ok) {
        $failed++;
    }
}

writeJsonFile('instagram_bot.json', []);
writeJsonFile('instagram_conversations.json', []);
igBotSettings(true);
check(strlen((string)igBotSettings()['verify_token']) === 24, 'verify token se pravi automatski');

igBotSaveSettings(['enabled' => '1', 'access_token' => 'IGAAtesttoken1234', 'app_secret' => 'secret123', 'api_base' => 'https://graph.instagram.com/v21.0', 'instructions' => '', 'handoff_keywords' => 'čovek, prevara', 'daily_limit' => 2]);
$body = '{"object":"instagram"}';
check(igBotVerifySignature($body, 'sha256=' . hash_hmac('sha256', $body, 'secret123')), 'ispravan potpis prolazi');
check(!igBotVerifySignature($body, 'sha256=' . hash_hmac('sha256', $body, 'drugo')) && !igBotVerifySignature($body, ''), 'lažan ili prazan potpis se odbija');
check(igBotMask('IGAAtesttoken1234') === 'IGAA…1234', 'token se prikazuje maskiran');
igBotSaveSettings(['enabled' => '1', 'access_token' => '', 'app_secret' => '', 'api_base' => 'http://zlo.example/v1', 'handoff_keywords' => 'čovek, prevara', 'daily_limit' => 2]);
check(igBotSettings()['access_token'] === 'IGAAtesttoken1234' && igBotSettings()['api_base'] === 'https://graph.instagram.com/v21.0', 'prazno polje zadržava token; nepoznata API adresa se odbija');

$payload = ['object' => 'instagram', 'entry' => [['id' => 'ME', 'messaging' => [
    ['sender' => ['id' => 'U1'], 'recipient' => ['id' => 'ME'], 'message' => ['mid' => 'm1', 'text' => 'Koliko vredi iPhone 15?']],
    ['sender' => ['id' => 'ME'], 'recipient' => ['id' => 'U1'], 'message' => ['mid' => 'm2', 'text' => 'echo', 'is_echo' => true]],
    ['sender' => ['id' => 'U2'], 'recipient' => ['id' => 'ME'], 'message' => ['mid' => 'm3', 'attachments' => [['type' => 'image']]]],
    ['sender' => ['id' => 'U3'], 'recipient' => ['id' => 'ME'], 'read' => ['mid' => 'x']],
]]]];
$events = igBotParseEvents($payload);
check(count($events) === 2 && $events[0]['sender'] === 'U1' && str_contains($events[1]['text'], 'sliku'), 'parsiranje: poruka + slika, bez echo i „pročitano“');

$opts = [
    ['id' => 'apple-iphone-15', 'brand' => 'Apple', 'name' => 'iPhone 15', 'count' => 3],
    ['id' => 'apple-iphone-15-pro', 'brand' => 'Apple', 'name' => 'iPhone 15 Pro', 'count' => 2],
    ['id' => 'apple-17-pro', 'brand' => 'Apple', 'name' => '17 Pro', 'count' => 1],
];
check((igBotFindModel('koliko vredi moj iphone 15 pro 256gb', $opts)['id'] ?? '') === 'apple-iphone-15-pro', 'u poruci prepoznaje iPhone 15 Pro (ne 15)');
check((igBotFindModel('imate li iphone15', $opts)['id'] ?? '') === 'apple-iphone-15', 'prepoznaje „iphone15“');
check(igBotFindModel('redmi note 17 pro', $opts) === null, '„17 pro“ bez iPhone/Apple se ne vezuje');
check(igBotFindMaxPrice('treba mi iphone do 600 evra') === 600 && igBotFindMaxPrice('imam 450€') === 450 && igBotFindMaxPrice('iphone 15') === null, 'čita budžet iz poruke');

$ctx = igBotContext('Koliko vredi iPhone 15?');
check(str_contains($ctx, '/postavi-oglas') && str_contains($ctx, 'NE otkupljujemo'), 'kontekst ima linkove i pravila sajta');

$fakeAi = static function (array $body) use (&$lastBody): array {
    $lastBody = $body;
    return ['ok' => true, 'json' => ['choices' => [['message' => ['content' => json_encode(['reply' => 'iPhone 15 je oko 600 €. Procena: https://x/procena', 'handoff' => false])]]]]];
};
$sentTo = [];
$fakeSend = static function (string $to, string $text) use (&$sentTo): array {
    $sentTo[] = [$to, $text];
    return ['ok' => true];
};

$r1 = igBotHandleMessage('U1', 'Koliko vredi iPhone 15?', 'm1', $fakeAi, $fakeSend);
check($r1['status'] === 'replied' && str_starts_with($sentTo[0][1], 'Zdravo! Ja sam automatski asistent'), 'prvi odgovor: predstavi se kao automatski asistent');
check(str_contains((string)($lastBody['messages'][0]['content'] ?? ''), 'Ne predstavljaj se kao čovek') && str_contains((string)end($lastBody['messages'])['content'], 'KONTEKST'), 'AI dobija pravila i kontekst');
$dup = igBotHandleMessage('U1', 'Koliko vredi iPhone 15?', 'm1', $fakeAi, $fakeSend);
check($dup['status'] === 'duplicate' && count($sentTo) === 1, 'ista poruka (Meta ponovi) ne dobija dva odgovora');

$r2 = igBotHandleMessage('U1', 'hocu da pricam sa covek odmah', 'm5', $fakeAi, $fakeSend);
check($r2['status'] === 'handoff' && str_contains((string)$r2['reply'], 'Prosleđujem'), 'ključna reč „čovek“ → prosleđuje tebi');
$r3 = igBotHandleMessage('U1', 'ima li neko?', 'm6', $fakeAi, $fakeSend);
check($r3['status'] === 'handoff_silent' && count($sentTo) === 2, 'posle prosleđivanja bot ćuti u tom razgovoru');
igBotReleaseHandoff('U1');

$r4 = igBotHandleMessage('U9', 'zdravo', 'm7', $fakeAi, $fakeSend);
check($r4['status'] === 'daily_limit', 'dnevni limit (2) zaustavlja AI odgovore');

$badAi = static fn(array $b): array => ['ok' => false, 'error' => 'HTTP 500'];
igBotSaveSettings(['enabled' => '1', 'handoff_keywords' => 'čovek', 'daily_limit' => 50, 'api_base' => 'https://graph.instagram.com/v21.0']);
$r5 = igBotHandleMessage('U7', 'pitanje', 'm8', $badAi, $fakeSend);
check($r5['status'] === 'handoff' && str_contains((string)$r5['reply'], 'kolegi'), 'AI greška → ljubazna poruka i prosleđivanje (bez izmišljanja)');

// Režimi slanja: Instagram login (IGAA, graph.instagram.com) i Unified/Facebook (EAA, graph.facebook.com).
igBotSaveSettings(['enabled' => '1', 'access_token' => 'IGAAinsttoken9999', 'api_base' => 'https://graph.instagram.com/v27.0', 'ig_account_id' => '', 'handoff_keywords' => 'čovek', 'daily_limit' => 50]);
$req = igBotBuildSendRequest('IGSID1', 'zdravo');
check(igBotApiMode() === 'instagram' && $req['url'] === 'https://graph.instagram.com/v27.0/me/messages' && $req['bearer'] === 'IGAAinsttoken9999' && $req['body'] === ['recipient' => ['id' => 'IGSID1'], 'message' => ['text' => 'zdravo']], 'Instagram login: graph.instagram.com/me/messages + Bearer');
igBotSaveSettings(['enabled' => '1', 'api_base' => 'https://graph.instagram.com/v27.0', 'ig_account_id' => '1784140000', 'handoff_keywords' => 'čovek', 'daily_limit' => 50]);
check(igBotBuildSendRequest('IGSID1', 'x')['url'] === 'https://graph.instagram.com/v27.0/1784140000/messages', 'Instagram login sa poznatim ID-jem: /<IG_ID>/messages');
check(igBotMaybeRefreshToken(true)['skipped'] ?? false ? false : true, 'IGAA token: produženje se pokušava (mreža može da odbije)');

igBotSaveSettings(['enabled' => '1', 'access_token' => 'EAAQunifiedtoken77', 'api_base' => 'https://graph.instagram.com/v21.0', 'ig_account_id' => '', 'handoff_keywords' => 'čovek', 'daily_limit' => 50]);
check(igBotApiMode() === 'facebook' && igBotApiBase() === 'https://graph.facebook.com/v27.0', 'EAA token automatski prelazi na graph.facebook.com/v27.0');
$noId = igBotBuildSendRequest('IGSID1', 'x');
check(empty($noId['ok']) && str_contains((string)$noId['error'], 'ID Instagram naloga'), 'Unified bez ID-ja naloga: jasna greška, ne šalje na /me');
igBotRememberAccountId(['object' => 'instagram', 'entry' => [['id' => '17841455555555555', 'messaging' => []]]]);
check(igBotSettings()['ig_account_id'] === '17841455555555555', 'ID naloga se pamti iz entry.id webhook-a');
$fb = igBotBuildSendRequest('IGSID2', 'ćao');
check($fb['ok'] && $fb['url'] === 'https://graph.facebook.com/v27.0/17841455555555555/messages?access_token=EAAQunifiedtoken77' && $fb['bearer'] === '' && $fb['body']['recipient']['id'] === 'IGSID2', 'Unified: POST graph.facebook.com/v27.0/<IG_ID>/messages?access_token=…');
check(igBotMaybeRefreshToken(true)['skipped'] === true, 'EAA token se ne produžava preko Instagram endpointa');
$longText = str_repeat('š', 900);
check(strlen((string)igBotBuildSendRequest('U', $longText)['body']['message']['text']) <= 1000, 'tekst poruke najviše 1000 bajtova (UTF-8)');
igBotRememberAccountId(['entry' => [['id' => 'nije-broj']]]);
check(igBotSettings()['ig_account_id'] === '17841455555555555', 'neispravan entry.id ne prepisuje sačuvani ID');

// Unified Login: poruka u obliku entry.changes[{field: messages, value}]; probni primer (entry.id 0) se preskače.
$chP = ['object' => 'instagram', 'entry' => [['id' => '17841455555555555', 'time' => 1, 'changes' => [['field' => 'messages', 'value' => ['sender' => ['id' => 'U77'], 'recipient' => ['id' => '17841455555555555'], 'timestamp' => '1', 'message' => ['mid' => 'mc1', 'text' => 'Ima li iPhone 15?']]]]]]];
$chEv = igBotParseEvents($chP);
check(count($chEv) === 1 && $chEv[0]['sender'] === 'U77' && $chEv[0]['text'] === 'Ima li iPhone 15?', 'poruka u obliku „changes“ se čita');
$sample = ['object' => 'instagram', 'entry' => [['id' => '0', 'time' => 1, 'changes' => [['field' => 'messages', 'value' => ['sender' => ['id' => '12334'], 'recipient' => ['id' => '23245'], 'message' => ['mid' => 'random_mid', 'text' => 'random_text']]]]]]];
check(igBotParseEvents($sample) === [], 'probni primer iz Meta panela (entry.id 0) ne dobija odgovor');

// Rezerva: Conversations API (kad webhook ne stiže).
writeJsonFile('instagram_poll_state.json', []);
igBotSaveSettings(['enabled' => '1', 'access_token' => 'EAAQunifiedtoken77', 'api_base' => 'https://graph.facebook.com/v27.0', 'ig_account_id' => '17841455555555555', 'handoff_keywords' => 'čovek', 'daily_limit' => 50]);
$now = gmdate('Y-m-d\\TH:i:s+0000');
$convJson = static function (array $msgs): array {
    return ['data' => [['id' => 'c1', 'messages' => ['data' => $msgs]]]];
};
$old = [['id' => 'old1', 'created_time' => '2026-01-01T10:00:00+0000', 'from' => ['id' => 'U50', 'username' => 'pera'], 'message' => 'stara poruka']];
$polledUrl = '';
$base = igBotPollConversations(static function (string $u) use (&$polledUrl, $convJson, $old) { $polledUrl = $u; return $convJson($old); }, $fakeAi, $fakeSend);
check(!empty($base['baseline']) && str_contains($polledUrl, 'graph.facebook.com/v27.0/17841455555555555/conversations?fields=messages%7Bid%2Ccreated_time%2Cfrom%2Cto%2Cmessage%7D'), 'prvo pokretanje samo pamti (Conversations API, dokumentovan upit)');
$sentBefore = count($sentTo);
$new = [
    ['id' => 'new1', 'created_time' => gmdate('Y-m-d\TH:i:s+0000', time() + 2), 'from' => ['id' => 'U50', 'username' => 'pera'], 'message' => 'Koliko vredi iPhone 15?'],
    ['id' => 'old1', 'created_time' => '2026-01-01T10:00:00+0000', 'from' => ['id' => 'U50', 'username' => 'pera'], 'message' => 'stara poruka'],
];
$p2 = igBotPollConversations(static fn(string $u) => $convJson($new), $fakeAi, $fakeSend);
check($p2['new'] === 1 && $p2['handled'] === 1 && count($sentTo) === $sentBefore + 1 && end($sentTo)[0] === 'U50', 'nova poruka dobija odgovor, stara ne');
$p3 = igBotPollConversations(static fn(string $u) => $convJson($new), $fakeAi, $fakeSend);
check($p3['new'] === 0 && count($sentTo) === $sentBefore + 1, 'ista poruka se ne obrađuje dvaput');
$replied = [
    ['id' => 'biz1', 'created_time' => gmdate('Y-m-d\TH:i:s+0000', time() + 5), 'from' => ['id' => '17841455555555555'], 'message' => 'odgovorio sam ručno'],
    ['id' => 'new2', 'created_time' => gmdate('Y-m-d\TH:i:s+0000', time() + 3), 'from' => ['id' => 'U51'], 'message' => 'pitanje'],
];
$p4 = igBotPollConversations(static fn(string $u) => $convJson($replied), $fakeAi, $fakeSend);
check($p4['new'] === 0, 'ako je nalog već odgovorio, bot ne odgovara');

// Dijagnostički log webhook-a: bez tajni, najviše 50 unosa, tekst do 80 znakova.
writeJsonFile('instagram_webhook_log.json', []);
$long = str_repeat('a', 200);
$sumP = ['object' => 'instagram', 'entry' => [['id' => '17841400000000000', 'time' => 1, 'messaging' => [['sender' => ['id' => 'U5'], 'message' => ['mid' => 'z', 'text' => $long]]]]]];
$summary = igBotPayloadSummary($sumP, igBotParseEvents($sumP));
check($summary['object'] === 'instagram' && $summary['entry_ids'] === ['17841400000000000'] && $summary['entry_keys'] === ['messaging'] && $summary['events'] === 1 && mb_strlen($summary['text']) === 80, 'sažetak: object, ID naloga, ključevi, broj događaja, tekst skraćen na 80');
$chg = igBotPayloadSummary(['object' => 'instagram', 'entry' => [['id' => '1', 'changes' => [['field' => 'messages', 'value' => []]]]]], []);
check($chg['entry_keys'] === ['changes'] && $chg['change_fields'] === ['messages'] && $chg['events'] === 0, 'sažetak prepoznaje oblik „changes“');
check(igBotPayloadSummary(null, [])['object'] === '(nije JSON)', 'ne-JSON telo');
for ($i = 0; $i < 60; $i++) {
    igBotLogWebhook(['method' => 'POST', 'signature_ok' => false, 'n' => $i] + $summary);
}
$wlog = igBotWebhookLog();
check(count($wlog) === 50 && $wlog[0]['n'] === 59, 'log čuva poslednjih 50, najnoviji prvi');
$rawLog = (string)file_get_contents(dirname(__DIR__) . '/data/instagram_webhook_log.json');
check(!str_contains($rawLog, 'IGAAtesttoken') && !str_contains($rawLog, 'secret123') && !str_contains($rawLog, $long), 'log ne sadrži token, secret ni ceo tekst');

if ($failed > 0) {
    echo "\n{$failed} provera nije prošlo.\n";
    exit(1);
}
echo "\nSve provere su prošle.\n";
exit(0);
