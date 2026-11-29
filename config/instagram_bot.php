<?php

declare(strict_types=1);

/**
 * Instagram DM asistent (zvanični Instagram API sa Instagram prijavom).
 *
 * Tok: Instagram → POST /api/instagram-webhook.php (proverava potpis) → odgovor 200 odmah
 * → posle odgovora: kontekst sa sajta (procena, cene, oglasi) + OpenAI → slanje odgovora
 * preko Instagram Send API-ja. Kad korisnik traži čoveka, žali se ili AI ne zna:
 * bot javlja da prosleđuje, obaveštava admina na Telegram i ćuti 24 h u tom razgovoru.
 *
 * Podešavanja (admin → Instagram bot) u dokumentu instagram_bot.json (nije u git-u):
 * enabled, access_token, app_secret, verify_token, api_base, instructions, handoff_keywords, daily_limit.
 * OpenAI ključ i model su isti kao za AI specifikacije.
 */

function igBotSettingsFilename(): string
{
    return 'instagram_bot.json';
}

function igBotConversationsFilename(): string
{
    return 'instagram_conversations.json';
}

/** @return array<string,mixed> */
function igBotSettings(bool $reload = false): array
{
    static $cache = null;
    if ($reload) {
        $cache = null;
    }
    if (is_array($cache)) {
        return $cache;
    }
    $s = readJsonFile(igBotSettingsFilename());
    $defaults = [
        'enabled' => false,
        'access_token' => '',
        'app_secret' => '',
        'verify_token' => '',
        'api_base' => 'https://graph.instagram.com/v27.0',
        'ig_account_id' => '',
        'instructions' => '',
        'handoff_keywords' => 'čovek, covek, operater, agent, admin, reklamacija, prevara, prevaren, policija, advokat, žalba, zalba',
        'daily_limit' => 300,
    ];
    $cache = array_merge($defaults, is_array($s) ? $s : []);
    if (trim((string)$cache['verify_token']) === '') {
        $cache['verify_token'] = bin2hex(random_bytes(12));
        writeJsonFile(igBotSettingsFilename(), $cache);
    }
    return $cache;
}

/** @param array<string,mixed> $input */
function igBotSaveSettings(array $input): void
{
    $s = igBotSettings(true);
    foreach (['access_token', 'app_secret'] as $secret) {
        if (!empty($input['clear_' . $secret])) {
            $s[$secret] = '';
        } elseif (trim((string)($input[$secret] ?? '')) !== '') {
            $s[$secret] = trim((string)$input[$secret]);
            if ($secret === 'access_token') {
                $s['token_refreshed_at'] = date('Y-m-d H:i:s');
            }
        }
    }
    $s['enabled'] = !empty($input['enabled']);
    $base = rtrim(trim((string)($input['api_base'] ?? '')), '/');
    if (preg_match('#^https://graph\.(instagram|facebook)\.com/v\d+\.\d+$#', $base) === 1) {
        $s['api_base'] = $base;
    }
    $igId = preg_replace('/\D/', '', (string)($input['ig_account_id'] ?? '')) ?? '';
    if (array_key_exists('ig_account_id', $input)) {
        $s['ig_account_id'] = $igId;
    }
    $s['instructions'] = mb_substr(trim((string)($input['instructions'] ?? '')), 0, 3000);
    $s['handoff_keywords'] = mb_substr(trim((string)($input['handoff_keywords'] ?? '')), 0, 600);
    $s['daily_limit'] = max(0, min(5000, (int)($input['daily_limit'] ?? 300)));
    $s['updated_at'] = date('Y-m-d H:i:s');
    writeJsonFile(igBotSettingsFilename(), $s);
    igBotSettings(true);
}

function igBotMask(string $secret): string
{
    $secret = trim($secret);
    return $secret === '' ? '' : mb_substr($secret, 0, 4) . '…' . mb_substr($secret, -4);
}

function igBotReady(): bool
{
    $s = igBotSettings();
    return !empty($s['enabled']) && trim((string)$s['access_token']) !== '' && trim((string)$s['app_secret']) !== ''
        && function_exists('phoneCatalogAiApiKey') && phoneCatalogAiApiKey() !== '';
}

/** Provera potpisa Meta webhook-a (X-Hub-Signature-256). */
function igBotVerifySignature(string $rawBody, string $header): bool
{
    $secret = trim((string)igBotSettings()['app_secret']);
    if ($secret === '' || !str_starts_with($header, 'sha256=')) {
        return false;
    }
    return hash_equals('sha256=' . hash_hmac('sha256', $rawBody, $secret), $header);
}

/**
 * Izvuci poruke iz webhook payload-a.
 *
 * @return list<array{sender:string,text:string,mid:string}>
 */
function igBotParseEvents(array $payload): array
{
    $out = [];
    foreach ((array)($payload['entry'] ?? []) as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $ownId = (string)($entry['id'] ?? '');
        if ($ownId === '0') {
            continue; // probni primer iz Meta panela (dugme „Test“), nije prava poruka
        }
        // Unified Login / Facebook Login for Business: entry.changes[{field, value}].
        $events = (array)($entry['messaging'] ?? []);
        foreach ((array)($entry['changes'] ?? []) as $change) {
            if (is_array($change) && ($change['field'] ?? '') === 'messages' && is_array($change['value'] ?? null)) {
                $events[] = $change['value'];
            }
        }
        foreach ($events as $ev) {
            if (!is_array($ev) || !is_array($ev['message'] ?? null)) {
                continue;
            }
            $msg = $ev['message'];
            $sender = (string)($ev['sender']['id'] ?? '');
            if (!empty($msg['is_echo']) || !empty($msg['is_deleted']) || $sender === '' || $sender === $ownId) {
                continue;
            }
            $text = trim((string)($msg['text'] ?? ''));
            if ($text === '' && !empty($msg['attachments'])) {
                $text = '[korisnik je poslao sliku ili prilog]';
            }
            if ($text === '') {
                continue;
            }
            $out[] = ['sender' => $sender, 'text' => mb_substr($text, 0, 1000), 'mid' => (string)($msg['mid'] ?? '')];
        }
    }
    return $out;
}

/** @return array<string,mixed> */
function igBotConversations(): array
{
    $doc = readJsonFile(igBotConversationsFilename());
    if (!isset($doc['threads']) || !is_array($doc['threads'])) {
        $doc['threads'] = [];
    }
    if (!isset($doc['seen']) || !is_array($doc['seen'])) {
        $doc['seen'] = [];
    }
    if (!isset($doc['daily']) || !is_array($doc['daily'])) {
        $doc['daily'] = [];
    }
    return $doc;
}

function igBotSaveConversations(array $doc): void
{
    // Najviše 500 razgovora, po 20 poruka.
    if (count($doc['threads']) > 500) {
        uasort($doc['threads'], static fn($a, $b) => strcmp((string)($b['updated_at'] ?? ''), (string)($a['updated_at'] ?? '')));
        $doc['threads'] = array_slice($doc['threads'], 0, 500, true);
    }
    $doc['seen'] = array_slice($doc['seen'], -300);
    writeJsonFile(igBotConversationsFilename(), $doc);
}

/**
 * Pronađi model telefona pomenut u poruci („koliko vredi moj iphone 13 pro 128gb“).
 *
 * @param list<array{id:string,brand:string,name:string,count:int}> $options
 */
function igBotFindModel(string $text, array $options): ?array
{
    $tokens = phoneCatalogTokens(phoneCatalogFold($text));
    if ($tokens === []) {
        return null;
    }
    $best = null;
    $bestLen = 0;
    foreach ($options as $opt) {
        $nameTokens = phoneCatalogTokens(phoneCatalogFold($opt['name']));
        if ($nameTokens === [] || !phoneCatalogAliasMatches($nameTokens, $tokens)) {
            continue;
        }
        if (phoneCatalogAliasIsGeneric($nameTokens) && !phoneCatalogTextMentionsBrand(phoneCatalogFold($opt['brand']), $tokens)) {
            continue;
        }
        if (count($nameTokens) > $bestLen) {
            $best = $opt;
            $bestLen = count($nameTokens);
        }
    }
    return $best;
}

/** „do 600 €“, „600e“, „ispod 500“ → 600. */
function igBotFindMaxPrice(string $text): ?int
{
    if (preg_match('/(?:do|ispod|max|maksimalno|budžet|budzet)\s*(\d{2,5})|(\d{2,5})\s*(?:€|eur\b|evra\b|e\b)/iu', $text, $m) === 1) {
        $v = (int)($m[1] !== '' ? $m[1] : ($m[2] ?? 0));
        return $v >= 20 && $v <= 5000 ? $v : null;
    }
    return null;
}

/**
 * Podaci sa sajta za AI (samo stvarni podaci, sa linkovima).
 */
function igBotContext(string $text): string
{
    $site = function_exists('seoSiteName') ? seoSiteName() : 'KupiTelefon';
    $lines = [];
    $lines[] = 'SAJT: ' . $site . ' (' . absoluteUrl('/') . ') — besplatan oglasnik za telefone, delove, opremu i servise u Srbiji. Mi NE prodajemo i NE otkupljujemo telefone; prodaju korisnici preko oglasa.';
    $lines[] = 'LINKOVI: postavi oglas ' . absoluteUrl('/postavi-oglas') . ' | procena vrednosti ' . absoluteUrl('/procena')
        . ' | katalog telefona ' . absoluteUrl('/katalog') . ' | provera IMEI ' . absoluteUrl('/provera-imei')
        . ' | servisi i prodavnice ' . absoluteUrl('/servisi') . ' | kako radi ' . absoluteUrl('/kako-radi');
    $email = function_exists('siteSettings') ? trim((string)(siteSettings()['contact_email'] ?? '')) : '';
    if ($email !== '') {
        $lines[] = 'KONTAKT: ' . $email;
    }

    $offersByModel = phoneCatalogOffersByModel();
    $options = priceEstimateModelOptions($offersByModel);
    $model = igBotFindModel($text, $options);
    if ($model !== null) {
        $label = $model['brand'] . ' ' . $model['name'];
        $catalog = phoneCatalogModel($model['id']);
        $offers = $offersByModel[$model['id']] ?? [];
        $est = priceEstimate(['model' => $model['id'], 'condition' => 'like', 'battery' => 'b95', 'adj' => []], $offers);
        if (!empty($est['ok'])) {
            $lines[] = 'PROCENA za ' . $label . ' (kao novo, baterija 95%+, iz ' . $est['count'] . ' oglasa): '
                . priceEstimateFormatEur($est['low']) . ' – ' . priceEstimateFormatEur($est['high'])
                . '. Tačna procena za stanje/bateriju/oštećenja: ' . absoluteUrl('/procena?model=' . rawurlencode($model['id']));
        }
        if ($catalog !== null) {
            $lines[] = 'SVI OGLASI ZA ' . $label . ': ' . absoluteUrl(phoneCatalogUrl($catalog));
        }
        $max = igBotFindMaxPrice($text);
        $list = [];
        foreach ($offers as $ad) {
            if (!phoneCatalogAdIsPhoneOffer($ad) || isAdPriceOpen($ad)) {
                continue;
            }
            $eur = adPriceEur($ad);
            if ($eur <= 0 || ($max !== null && $eur > $max)) {
                continue;
            }
            $list[] = ['eur' => $eur, 'ad' => $ad];
        }
        usort($list, static fn($a, $b) => $a['eur'] <=> $b['eur']);
        $list = array_slice($list, 0, 3);
        if ($list !== []) {
            $lines[] = 'OGLASI' . ($max !== null ? ' do ' . $max . ' €' : ' (najjeftiniji)') . ':';
            foreach ($list as $row) {
                $o = phoneCatalogPublicOffer($row['ad']);
                $lines[] = '- ' . $o['title'] . ', ' . $o['price_label'] . ($o['city'] !== '' ? ', ' . $o['city'] : '') . ': ' . absoluteUrl($o['href']);
            }
        } elseif ($max !== null) {
            $lines[] = 'OGLASI: nema oglasa za ' . $label . ' do ' . $max . ' €.';
        }
    } else {
        $lines[] = 'MODEL: u poruci nije prepoznat model koji ima oglase na sajtu.';
    }
    return implode("\n", $lines);
}

function igBotSystemPrompt(): string
{
    $site = function_exists('seoSiteName') ? seoSiteName() : 'KupiTelefon';
    $extra = trim((string)igBotSettings()['instructions']);
    return 'Ti si automatski asistent podrške za ' . $site . ' na Instagramu. Ponašaš se kao ljubazan, profesionalan agent.' . "\n"
        . 'Pravila:' . "\n"
        . '- Piši na srpskom, latinicom, na „ti“, kratko: najviše 3–4 rečenice. Bez emotikona osim ako ih korisnik koristi.' . "\n"
        . '- Koristi SAMO podatke iz bloka KONTEKST. Ne izmišljaj cene, oglase, linkove, rokove ni pravila. Ako podatak nemaš, reci to i daj odgovarajući link.' . "\n"
        . '- Linkove prepiši tačno kako su u kontekstu.' . "\n"
        . '- Sajt je oglasnik: ne prodajemo, ne otkupljujemo i ne garantujemo za oglase. Ne obećavaj ništa u ime prodavaca.' . "\n"
        . '- Nikad ne traži lozinke, kodove iz SMS-a, podatke kartice ni uplate.' . "\n"
        . '- Ne predstavljaj se kao čovek. Ako te pitaju, reci da si automatski asistent.' . "\n"
        . '- handoff=true kad: korisnik traži čoveka/operatera, žali se, prijavljuje prevaru ili problem sa nalogom/uplatom, ili ne možeš pouzdano da pomogneš. Tada u reply napiši kratko da prosleđuješ kolegi koji će odgovoriti uskoro.'
        . ($extra !== '' ? "\n\nDodatna uputstva vlasnika:\n" . $extra : '');
}

/**
 * Napravi odgovor (bez slanja). $ai = test zamena za OpenAI poziv.
 *
 * @param list<array{role:string,text:string}> $history
 * @return array{ok:bool,reply:string,handoff:bool,error?:string}
 */
function igBotGenerateReply(string $text, array $history = [], ?callable $ai = null): array
{
    $keywords = array_filter(array_map(static fn($k) => phoneCatalogFold(trim($k)), explode(',', (string)igBotSettings()['handoff_keywords'])));
    $folded = ' ' . phoneCatalogFold($text) . ' ';
    foreach ($keywords as $kw) {
        if ($kw !== '' && str_contains($folded, ' ' . $kw . ' ')) {
            return ['ok' => true, 'reply' => 'Razumem. Prosleđujem tvoju poruku kolegi, javiće ti se ovde čim bude moguće.', 'handoff' => true];
        }
    }

    $messages = [['role' => 'system', 'content' => igBotSystemPrompt()]];
    foreach (array_slice($history, -8) as $h) {
        $messages[] = ['role' => $h['role'] === 'bot' ? 'assistant' : 'user', 'content' => (string)$h['text']];
    }
    $messages[] = ['role' => 'user', 'content' => "KONTEKST:\n" . igBotContext($text) . "\n\nPORUKA KORISNIKA:\n" . $text];

    $body = [
        'model' => phoneCatalogAiModelName(),
        'messages' => $messages,
        'response_format' => ['type' => 'json_schema', 'json_schema' => [
            'name' => 'reply', 'strict' => true,
            'schema' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['reply', 'handoff'],
                'properties' => ['reply' => ['type' => 'string'], 'handoff' => ['type' => 'boolean']]],
        ]],
    ];
    $res = $ai !== null ? $ai($body) : phoneCatalogAiPostJson('https://api.openai.com/v1/chat/completions', $body, phoneCatalogAiApiKey(), 40);
    if (empty($res['ok'])) {
        return ['ok' => false, 'reply' => '', 'handoff' => true, 'error' => (string)($res['error'] ?? 'AI greška')];
    }
    $data = json_decode((string)($res['json']['choices'][0]['message']['content'] ?? ''), true);
    $reply = is_array($data) ? trim((string)($data['reply'] ?? '')) : '';
    if ($reply === '') {
        return ['ok' => false, 'reply' => '', 'handoff' => true, 'error' => 'AI nije vratio odgovor.'];
    }
    return ['ok' => true, 'reply' => mb_substr($reply, 0, 950), 'handoff' => !empty($data['handoff'])];
}

/**
 * Režim API-ja:
 *  - 'instagram' — Instagram API sa Instagram prijavom: graph.instagram.com, Instagram User token (IGAA…),
 *                  Authorization: Bearer, POST /<IG_ID>/messages ili /me/messages.
 *  - 'facebook'  — Instagram API sa Unified Login (ili Facebook Login): graph.facebook.com, token EAA…
 *                  (Business Integration System User / Page token), ID Instagram naloga u putanji,
 *                  token kao access_token parametar. /me ovde NIJE Instagram nalog.
 * Token EAA… uz graph.instagram.com adresu automatski prelazi na graph.facebook.com.
 */
function igBotApiMode(): string
{
    $s = igBotSettings();
    $token = trim((string)$s['access_token']);
    if (str_contains((string)$s['api_base'], 'graph.facebook.com') || str_starts_with($token, 'EAA')) {
        return 'facebook';
    }
    return 'instagram';
}

function igBotApiBase(): string
{
    $base = rtrim((string)igBotSettings()['api_base'], '/');
    if (igBotApiMode() === 'facebook' && !str_contains($base, 'graph.facebook.com')) {
        return 'https://graph.facebook.com/v27.0';
    }
    return $base;
}

/**
 * Sastavi zahtev za slanje (bez slanja), da bi se mogao testirati.
 *
 * @return array{ok:bool,url?:string,body?:array<string,mixed>,bearer?:string,error?:string}
 */
function igBotBuildSendRequest(string $recipientId, string $text): array
{
    $s = igBotSettings();
    $token = trim((string)$s['access_token']);
    $igId = trim((string)($s['ig_account_id'] ?? ''));
    $body = ['recipient' => ['id' => $recipientId], 'message' => ['text' => mb_strcut($text, 0, 1000, 'UTF-8')]];
    if (igBotApiMode() === 'facebook') {
        if ($igId === '') {
            return ['ok' => false, 'error' => 'Nepoznat ID Instagram naloga: sačekaj prvu poruku (upisuje se sam) ili ga unesi u adminu.'];
        }
        return ['ok' => true, 'url' => igBotApiBase() . '/' . rawurlencode($igId) . '/messages?' . http_build_query(['access_token' => $token]), 'body' => $body, 'bearer' => ''];
    }
    $path = $igId !== '' ? '/' . rawurlencode($igId) . '/messages' : '/me/messages';
    return ['ok' => true, 'url' => igBotApiBase() . $path, 'body' => $body, 'bearer' => $token];
}

/**
 * POST JSON na Graph API. Token se nikad ne vraća u poruci greške.
 *
 * @return array{ok:bool,status:int,json?:array<string,mixed>,error:string}
 */
function igBotGraphPost(string $url, array $body, string $bearer = '', ?string $formBody = null): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'error' => 'PHP curl nije dostupan.'];
    }
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'status' => 0, 'error' => 'curl_init nije uspeo.'];
    }
    $headers = [$formBody !== null ? 'Content-Type: application/x-www-form-urlencoded' : 'Content-Type: application/json'];
    if ($bearer !== '') {
        $headers[] = 'Authorization: Bearer ' . $bearer;
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => $formBody ?? json_encode($body, JSON_UNESCAPED_UNICODE),
    ]);
    $resp = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($resp === false) {
        return ['ok' => false, 'status' => 0, 'error' => 'Mreža: ' . $err];
    }
    $json = json_decode((string)$resp, true);
    if ($status < 200 || $status >= 300) {
        $msg = is_array($json) ? (string)($json['error']['message'] ?? '') : '';
        $code = is_array($json) ? (string)($json['error']['code'] ?? '') : '';
        return ['ok' => false, 'status' => $status, 'error' => 'Instagram HTTP ' . $status . ($code !== '' ? ' (kod ' . $code . ')' : '') . ($msg !== '' ? ': ' . mb_substr($msg, 0, 240) : '')];
    }
    return ['ok' => true, 'status' => $status, 'json' => is_array($json) ? $json : [], 'error' => ''];
}

/** Pošalji tekst preko Instagram Send API-ja. @return array{ok:bool,error?:string} */
function igBotSend(string $recipientId, string $text): array
{
    $req = igBotBuildSendRequest($recipientId, $text);
    if (empty($req['ok'])) {
        return ['ok' => false, 'error' => (string)$req['error']];
    }
    $res = igBotGraphPost((string)$req['url'], (array)$req['body'], (string)$req['bearer']);
    return $res['ok'] ? ['ok' => true] : ['ok' => false, 'error' => $res['error']];
}

/** Zapamti ID Instagram naloga iz webhook-a (entry.id), ako ga još nema. */
function igBotRememberAccountId(array $payload): void
{
    $id = '';
    foreach ((array)($payload['entry'] ?? []) as $entry) {
        if (is_array($entry) && preg_match('/^\d{5,30}$/', (string)($entry['id'] ?? '')) === 1) {
            $id = (string)$entry['id'];
            break;
        }
    }
    if ($id === '' || trim((string)(igBotSettings()['ig_account_id'] ?? '')) === $id) {
        return;
    }
    $doc = readJsonFile(igBotSettingsFilename());
    $doc['ig_account_id'] = $id;
    writeJsonFile(igBotSettingsFilename(), $doc);
    igBotSettings(true);
}

/**
 * Unified Login: Instagram nalozi dodeljeni tokenu (GET /me/assigned_instagram_accounts).
 *
 * @return array{ok:bool,ids?:list<string>,error?:string}
 */
function igBotFetchAssignedAccounts(): array
{
    if (igBotApiMode() !== 'facebook' || !function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'Samo za Unified/Facebook token (EAA…).'];
    }
    $ch = curl_init(igBotApiBase() . '/me/assigned_instagram_accounts?' . http_build_query(['access_token' => trim((string)igBotSettings()['access_token'])]));
    if ($ch === false) {
        return ['ok' => false, 'error' => 'curl_init nije uspeo.'];
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10]);
    $resp = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = is_string($resp) ? json_decode($resp, true) : null;
    if ($status !== 200 || !is_array($json)) {
        $msg = is_array($json) ? (string)($json['error']['message'] ?? '') : '';
        return ['ok' => false, 'error' => 'HTTP ' . $status . ($msg !== '' ? ': ' . mb_substr($msg, 0, 200) : '')];
    }
    $ids = [];
    foreach ((array)($json['data'] ?? []) as $row) {
        if (is_array($row) && isset($row['id'])) {
            $ids[] = (string)$row['id'];
        }
    }
    return ['ok' => true, 'ids' => $ids];
}

/**
 * Unified Login: pretplati Instagram nalog na webhook polje „messages“
 * (POST /<INSTAGRAM_ACCOUNT_ID>/subscribed_apps). Bez ovoga Meta ne šalje poruke.
 *
 * @return array{ok:bool,error?:string}
 */
function igBotSubscribeAccount(): array
{
    $igId = trim((string)(igBotSettings()['ig_account_id'] ?? ''));
    if (igBotApiMode() !== 'facebook') {
        return ['ok' => false, 'error' => 'Pretplata naloga ovim putem važi za Unified/Facebook token (EAA…).'];
    }
    if ($igId === '') {
        return ['ok' => false, 'error' => 'Prvo unesi ID Instagram naloga (ili klikni „Pronađi ID naloga“).'];
    }
    $res = igBotGraphPost(igBotApiBase() . '/' . rawurlencode($igId) . '/subscribed_apps', [], '', http_build_query([
        'subscribed_fields' => 'messages',
        'access_token' => trim((string)igBotSettings()['access_token']),
    ]));
    if (!$res['ok']) {
        return ['ok' => false, 'error' => $res['error']];
    }
    return !empty($res['json']['success']) ? ['ok' => true] : ['ok' => false, 'error' => 'Meta nije potvrdila pretplatu.'];
}

function igBotNotifyAdmin(string $senderId, string $text, string $why): void
{
    if (!function_exists('telegramFbShareChatIds') || !function_exists('telegramSendMessage')) {
        return;
    }
    $msg = "Instagram: korisnik traži čoveka ({$why}).\nPoruka: " . mb_substr($text, 0, 500)
        . "\nOdgovori u Instagram inbox-u: https://www.instagram.com/direct/inbox/\nBot ćuti u ovom razgovoru 24 h (admin → Instagram bot → Vrati botu).";
    foreach (telegramFbShareChatIds() as $chatId) {
        telegramSendMessage((string)$chatId, $msg);
    }
}

/**
 * Obradi jednu dolaznu poruku. $ai/$send = test zamene.
 *
 * @return array{status:string,reply?:string,error?:string}
 */
function igBotHandleMessage(string $sender, string $text, string $mid = '', ?callable $ai = null, ?callable $send = null): array
{
    $doc = igBotConversations();
    if ($mid !== '' && in_array($mid, $doc['seen'], true)) {
        return ['status' => 'duplicate'];
    }
    if ($mid !== '') {
        $doc['seen'][] = $mid;
    }
    $thread = $doc['threads'][$sender] ?? ['messages' => [], 'handoff_until' => null, 'created_at' => date('Y-m-d H:i:s')];
    $isNew = $thread['messages'] === [];
    $thread['messages'][] = ['role' => 'user', 'text' => $text, 'at' => date('Y-m-d H:i:s')];
    $thread['updated_at'] = date('Y-m-d H:i:s');

    $save = static function () use (&$doc, &$thread, $sender): void {
        $thread['messages'] = array_slice($thread['messages'], -20);
        $doc['threads'][$sender] = $thread;
        igBotSaveConversations($doc);
    };

    if (!empty($thread['handoff_until']) && strtotime((string)$thread['handoff_until']) > time()) {
        $save();
        return ['status' => 'handoff_silent'];
    }
    $today = date('Y-m-d');
    if ((int)($doc['daily'][$today] ?? 0) >= (int)igBotSettings()['daily_limit']) {
        $save();
        return ['status' => 'daily_limit'];
    }
    $doc['daily'] = [$today => (int)($doc['daily'][$today] ?? 0) + 1];

    $gen = igBotGenerateReply($text, array_slice($thread['messages'], 0, -1), $ai);
    $reply = $gen['ok'] ? $gen['reply'] : 'Hvala na poruci! Prosleđujem je kolegi, javiće ti se ovde uskoro.';
    if ($isNew) {
        $reply = 'Zdravo! Ja sam automatski asistent ' . (function_exists('seoSiteName') ? seoSiteName() : 'KupiTelefon') . ". \n\n" . $reply;
    }
    $sent = $send !== null ? $send($sender, $reply) : igBotSend($sender, $reply);
    $thread['messages'][] = ['role' => 'bot', 'text' => $reply, 'at' => date('Y-m-d H:i:s'), 'sent' => !empty($sent['ok'])];
    if (!empty($gen['handoff'])) {
        $thread['handoff_until'] = date('Y-m-d H:i:s', time() + 86400);
        igBotNotifyAdmin($sender, $text, $gen['ok'] ? 'zahtev/AI' : 'AI greška: ' . ($gen['error'] ?? ''));
    }
    if (empty($sent['ok'])) {
        $thread['last_error'] = (string)($sent['error'] ?? 'slanje nije uspelo');
    }
    $save();
    return ['status' => !empty($sent['ok']) ? ($gen['handoff'] ? 'handoff' : 'replied') : 'send_failed', 'reply' => $reply, 'error' => $sent['error'] ?? null];
}

/**
 * Instagram token (Instagram prijava) važi ~60 dana. Produži ga kad je stariji od 20 dana.
 * Poziva se iz webhook-a i admina; ne radi ništa ako je skoro produžen.
 *
 * @return array{ok:bool,skipped?:bool,error?:string}
 */
function igBotMaybeRefreshToken(bool $force = false): array
{
    $s = igBotSettings();
    $token = trim((string)$s['access_token']);
    // Produženje važi samo za Instagram login token (IGAA…); Unified/Facebook token (EAA…) se ne dira.
    if ($token === '' || igBotApiMode() !== 'instagram' || !str_starts_with($token, 'IGAA')) {
        return ['ok' => false, 'skipped' => true];
    }
    $last = strtotime((string)($s['token_refreshed_at'] ?? $s['updated_at'] ?? '')) ?: 0;
    if (!$force && $last > time() - 20 * 86400) {
        return ['ok' => true, 'skipped' => true];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'PHP curl nije dostupan.'];
    }
    $ch = curl_init('https://graph.instagram.com/refresh_access_token?' . http_build_query(['grant_type' => 'ig_refresh_token', 'access_token' => $token]));
    if ($ch === false) {
        return ['ok' => false, 'error' => 'curl_init nije uspeo.'];
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10]);
    $resp = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $json = is_string($resp) ? json_decode($resp, true) : null;
    $new = is_array($json) ? trim((string)($json['access_token'] ?? '')) : '';
    if ($status !== 200 || $new === '') {
        $msg = is_array($json) ? (string)($json['error']['message'] ?? '') : '';
        return ['ok' => false, 'error' => 'Produženje tokena nije uspelo (HTTP ' . $status . ($msg !== '' ? ': ' . mb_substr($msg, 0, 160) : '') . ').'];
    }
    $doc = readJsonFile(igBotSettingsFilename());
    $doc['access_token'] = $new;
    $doc['token_refreshed_at'] = date('Y-m-d H:i:s');
    if (isset($json['expires_in'])) {
        $doc['token_expires_at'] = date('Y-m-d H:i:s', time() + (int)$json['expires_in']);
    }
    writeJsonFile(igBotSettingsFilename(), $doc);
    igBotSettings(true);
    return ['ok' => true];
}

function igBotWebhookLogFilename(): string
{
    return 'instagram_webhook_log.json';
}

/**
 * Dijagnostika: zapiši osnovno o svakom webhook zahtevu (poslednjih 50).
 * Nikad ne upisuje token, app secret ni ceo payload; tekst poruke najviše 80 znakova.
 *
 * @param array<string,mixed> $row
 */
function igBotLogWebhook(array $row): void
{
    $log = readJsonFile(igBotWebhookLogFilename());
    $log = array_values(array_filter(is_array($log) ? $log : [], 'is_array'));
    $log[] = array_merge(['at' => date('Y-m-d H:i:s')], $row);
    writeJsonFile(igBotWebhookLogFilename(), array_slice($log, -50));
}

/**
 * Bezbedan sažetak payload-a za log: object, ID-jevi naloga, ključevi u entry, broj događaja, početak teksta.
 *
 * @param array<string,mixed>|null $payload
 * @return array<string,mixed>
 */
function igBotPayloadSummary(?array $payload, array $events): array
{
    $entryIds = [];
    $entryKeys = [];
    $changeFields = [];
    foreach ((array)($payload['entry'] ?? []) as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        if (isset($entry['id'])) {
            $entryIds[] = (string)$entry['id'];
        }
        foreach (array_keys($entry) as $k) {
            if (!in_array($k, ['id', 'time'], true)) {
                $entryKeys[(string)$k] = true;
            }
        }
        foreach ((array)($entry['changes'] ?? []) as $change) {
            if (is_array($change) && isset($change['field'])) {
                $changeFields[(string)$change['field']] = true;
            }
        }
    }
    return [
        'object' => is_array($payload) ? (string)($payload['object'] ?? '') : '(nije JSON)',
        'entry_ids' => array_slice(array_values(array_unique($entryIds)), 0, 5),
        'entry_keys' => array_keys($entryKeys),
        'change_fields' => array_keys($changeFields),
        'events' => count($events),
        'text' => $events !== [] ? mb_substr((string)$events[0]['text'], 0, 80) : '',
    ];
}

/** @return list<array<string,mixed>> najnoviji prvi */
function igBotWebhookLog(): array
{
    $log = readJsonFile(igBotWebhookLogFilename());
    return array_reverse(array_values(array_filter(is_array($log) ? $log : [], 'is_array')));
}

function igBotPollStateFilename(): string
{
    return 'instagram_poll_state.json';
}

/**
 * Rezerva kad webhook ne dostavlja poruke (Meta: „Temporary limitation for messaging webhooks“):
 * Conversations API — GET /{ig-user-id}/conversations?fields=messages{id,created_time,from,to,message}
 * na graph.facebook.com sa Unified tokenom. Prvo pokretanje samo zapamti postojeće poruke (bez odgovora).
 * Odgovara samo na poruke korisnika posle kojih nalog još nije odgovorio.
 *
 * @param callable|null $fetch test zamena: fn(string $url): ?array (JSON)
 * @return array{ok:bool,error?:string,baseline?:bool,checked:int,new:int,handled:int}
 */
function igBotPollConversations(?callable $fetch = null, ?callable $ai = null, ?callable $send = null): array
{
    $report = ['ok' => true, 'checked' => 0, 'new' => 0, 'handled' => 0];
    $s = igBotSettings();
    $igId = trim((string)($s['ig_account_id'] ?? ''));
    if (igBotApiMode() !== 'facebook' || $igId === '') {
        return ['ok' => false, 'error' => 'Za proveru razgovora treba Unified token (EAA…) i ID Instagram naloga.'] + $report;
    }
    if ($fetch === null && !igBotReady()) {
        return ['ok' => false, 'error' => 'Bot nije spreman (uključen, token, secret, OpenAI).'] + $report;
    }
    $url = igBotApiBase() . '/' . rawurlencode($igId) . '/conversations?' . http_build_query([
        'fields' => 'messages{id,created_time,from,to,message}',
        'access_token' => trim((string)$s['access_token']),
    ]);
    if ($fetch !== null) {
        $json = $fetch($url);
    } else {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 10]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $json = is_string($resp) ? json_decode($resp, true) : null;
        if ($code !== 200) {
            $msg = is_array($json) ? (string)($json['error']['message'] ?? '') : '';
            return ['ok' => false, 'error' => 'Conversations API HTTP ' . $code . ($msg !== '' ? ': ' . mb_substr($msg, 0, 200) : '')] + $report;
        }
    }
    if (!is_array($json)) {
        return ['ok' => false, 'error' => 'Conversations API nije vratio JSON.'] + $report;
    }

    $report['conversations'] = [];
    foreach ((array)($json['data'] ?? []) as $c) {
        $msgs = array_values(array_filter((array)($c['messages']['data'] ?? []), 'is_array'));
        $first = $msgs[0] ?? null;
        $report['conversations'][] = [
            'messages' => count($msgs),
            'newest_at' => is_array($first) ? (string)($first['created_time'] ?? '') : '',
            'newest_from' => is_array($first) ? (((string)($first['from']['id'] ?? '') === $igId) ? 'mi (nalog)' : 'korisnik …' . substr((string)($first['from']['id'] ?? ''), -5)) : '',
            'newest_seen' => is_array($first) && in_array((string)($first['id'] ?? ''), igBotConversations()['seen'], true),
        ];
    }
    $report['raw_keys'] = array_keys($json);

    $state = readJsonFile(igBotPollStateFilename());
    $baseline = empty($state['initialized_at']);
    $since = $baseline ? time() : (strtotime((string)$state['initialized_at']) ?: time());
    $conv = igBotConversations();
    $seen = array_flip($conv['seen']);
    $todo = [];
    foreach ((array)($json['data'] ?? []) as $c) {
        $msgs = (array)($c['messages']['data'] ?? []);
        // Najnovije prvo: uzmi poruke korisnika do prve poruke našeg naloga.
        $pending = [];
        foreach ($msgs as $m) {
            if (!is_array($m)) {
                continue;
            }
            $report['checked']++;
            $from = (string)($m['from']['id'] ?? '');
            if ($from === $igId || $from === '') {
                break;
            }
            $pending[] = $m;
        }
        foreach (array_reverse($pending) as $m) {
            $mid = (string)($m['id'] ?? '');
            $at = strtotime((string)($m['created_time'] ?? '')) ?: 0;
            if ($mid === '' || isset($seen[$mid]) || $baseline || $at < $since - 5) {
                continue;
            }
            $todo[] = ['sender' => (string)$m['from']['id'], 'text' => mb_substr(trim((string)($m['message'] ?? '')) ?: '[korisnik je poslao sliku ili prilog]', 0, 1000), 'mid' => $mid];
        }
    }
    if ($baseline) {
        // Zapamti sve postojeće poruke da im ne odgovaramo naknadno.
        foreach ((array)($json['data'] ?? []) as $c) {
            foreach ((array)($c['messages']['data'] ?? []) as $m) {
                if (is_array($m) && !empty($m['id'])) {
                    $conv['seen'][] = (string)$m['id'];
                }
            }
        }
        igBotSaveConversations($conv);
        writeJsonFile(igBotPollStateFilename(), ['initialized_at' => date('c'), 'last_run' => date('c')]);
        return $report + ['baseline' => true];
    }
    $report['new'] = count($todo);
    foreach ($todo as $ev) {
        $r = igBotHandleMessage($ev['sender'], $ev['text'], $ev['mid'], $ai, $send);
        if (($r['status'] ?? '') !== 'duplicate') {
            $report['handled']++;
        }
    }
    $state['last_run'] = date('c');
    writeJsonFile(igBotPollStateFilename(), $state);
    return $report;
}

function igBotReleaseHandoff(string $sender): void
{
    $doc = igBotConversations();
    if (isset($doc['threads'][$sender])) {
        $doc['threads'][$sender]['handoff_until'] = null;
        igBotSaveConversations($doc);
    }
}
