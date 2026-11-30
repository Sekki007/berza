<?php

declare(strict_types=1);

/**
 * AI specifikacije za katalog telefona (OpenAI / ChatGPT API).
 *
 * Tok:
 *  1. Kad se objavi oglas telefona, model se poveže sa katalogom. Ako model
 *     ne postoji, pravi se stub (identitet iz oglasa).
 *  2. Ako model nema specifikacije, OpenAI se pita za tehničke podatke.
 *  3. Svaki AI red dobija izvor kind=ai, pa je na stranici modela jasno
 *     označeno da su podaci automatski generisani i da mogu imati greške.
 *
 * Postojeće (proizvođačke, ručne) specifikacije se nikad ne prepisuju: AI puni samo
 * modele bez ijedne specifikacije (osim uz --force, gde menja samo AI redove).
 *
 * Podešavanje: admin → Katalog telefona → AI specifikacije (ključ, model,
 * limit), ili .env kao rezerva:
 *   OPENAI_API_KEY=sk-...
 *   OPENAI_MODEL=gpt-4o-mini
 *   PHONE_CATALOG_AI_ENABLED=true
 *   PHONE_CATALOG_AI_DAILY_LIMIT=50
 */

function phoneCatalogAiSettingsFilename(): string
{
    return 'ai_settings.json';
}

/**
 * Podešavanja iz admin panela (imaju prednost nad .env).
 *
 * @return array{api_key?:string,model?:string,enabled?:bool,daily_limit?:int,updated_at?:string}
 */
function phoneCatalogAiStoredSettings(bool $reload = false): array
{
    static $cache = null;
    if ($reload) {
        $cache = null;
    }
    if (is_array($cache)) {
        return $cache;
    }
    $cache = function_exists('readJsonFile') ? readJsonFile(phoneCatalogAiSettingsFilename()) : [];
    return $cache;
}

/** @param array<string,mixed> $input */
function phoneCatalogAiSaveSettings(array $input): void
{
    $current = phoneCatalogAiStoredSettings(true);
    $next = $current;
    if (!empty($input['clear_key'])) {
        unset($next['api_key']);
    } else {
        $key = trim((string)($input['api_key'] ?? ''));
        if ($key !== '') {
            $next['api_key'] = $key;
        }
    }
    $model = trim((string)($input['model'] ?? ''));
    if ($model !== '' && preg_match('/^[A-Za-z0-9._:-]{2,80}$/', $model) === 1) {
        $next['model'] = $model;
    }
    $next['enabled'] = !empty($input['enabled']);
    if (array_key_exists('web_search', $input)) {
        $next['web_search'] = !empty($input['web_search']);
    }
    if (isset($input['daily_limit'])) {
        $next['daily_limit'] = max(0, min(5000, (int)$input['daily_limit']));
    }
    $next['updated_at'] = date('Y-m-d H:i:s');
    writeJsonFile(phoneCatalogAiSettingsFilename(), $next);
    phoneCatalogAiStoredSettings(true);
}

function phoneCatalogAiEnv(string $key, string $default = ''): string
{
    return trim((string)(function_exists('envValue') ? envValue($key, $default) : (getenv($key) ?: $default)));
}

/** Odakle je ključ: 'admin', 'env' ili ''. */
function phoneCatalogAiKeySource(): string
{
    if (trim((string)(phoneCatalogAiStoredSettings()['api_key'] ?? '')) !== '') {
        return 'admin';
    }
    return phoneCatalogAiEnv('OPENAI_API_KEY') !== '' ? 'env' : '';
}

function phoneCatalogAiApiKey(): string
{
    $stored = trim((string)(phoneCatalogAiStoredSettings()['api_key'] ?? ''));
    return $stored !== '' ? $stored : phoneCatalogAiEnv('OPENAI_API_KEY');
}

/** „sk-…abcd“ za prikaz, nikad ceo ključ. */
function phoneCatalogAiMaskedKey(): string
{
    $key = phoneCatalogAiApiKey();
    if ($key === '') {
        return '';
    }
    return mb_substr($key, 0, 3) . '…' . mb_substr($key, -4);
}

function phoneCatalogAiModelName(): string
{
    $stored = trim((string)(phoneCatalogAiStoredSettings()['model'] ?? ''));
    if ($stored !== '') {
        return $stored;
    }
    $model = phoneCatalogAiEnv('OPENAI_MODEL');
    return $model !== '' ? $model : 'gpt-4o-mini';
}

function phoneCatalogAiEnabled(): bool
{
    $stored = phoneCatalogAiStoredSettings();
    if (array_key_exists('enabled', $stored)) {
        if (empty($stored['enabled'])) {
            return false;
        }
    } else {
        $flag = strtolower(phoneCatalogAiEnv('PHONE_CATALOG_AI_ENABLED', 'true'));
        if (in_array($flag, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }
    }
    return phoneCatalogAiApiKey() !== '';
}

/** Pretraga interneta pre odgovora (za telefone novije od znanja modela). Podrazumevano uključena. */
function phoneCatalogAiWebSearchEnabled(): bool
{
    $stored = phoneCatalogAiStoredSettings();
    if (array_key_exists('web_search', $stored)) {
        return !empty($stored['web_search']);
    }
    $flag = strtolower(phoneCatalogAiEnv('PHONE_CATALOG_AI_WEB_SEARCH', 'true'));
    return !in_array($flag, ['0', 'false', 'no', 'off'], true);
}

function phoneCatalogAiDailyLimit(): int
{
    $stored = phoneCatalogAiStoredSettings();
    if (isset($stored['daily_limit'])) {
        return max(0, (int)$stored['daily_limit']);
    }
    return max(0, (int)phoneCatalogAiEnv('PHONE_CATALOG_AI_DAILY_LIMIT', '50'));
}

/**
 * Proveri ključ i model jednim jeftinim pozivom (bez generisanja teksta).
 *
 * @return array{ok:bool,message:string}
 */
function phoneCatalogAiTestConnection(): array
{
    $key = phoneCatalogAiApiKey();
    if ($key === '') {
        return ['ok' => false, 'message' => 'Nema API ključa.'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'message' => 'PHP curl nije dostupan.'];
    }
    $model = phoneCatalogAiModelName();
    $ch = curl_init('https://api.openai.com/v1/models/' . rawurlencode($model));
    if ($ch === false) {
        return ['ok' => false, 'message' => 'curl_init nije uspeo.'];
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key],
    ]);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
        return ['ok' => false, 'message' => 'Mreža: ' . $error];
    }
    if ($status === 200) {
        return ['ok' => true, 'message' => 'Veza radi. Model ' . $model . ' je dostupan.'];
    }
    $decoded = json_decode((string)$response, true);
    $msg = is_array($decoded) ? (string)($decoded['error']['message'] ?? '') : '';
    if ($status === 401) {
        return ['ok' => false, 'message' => 'Ključ nije ispravan (401).'];
    }
    if ($status === 404) {
        return ['ok' => false, 'message' => 'Model „' . $model . '“ ne postoji ili nije dostupan ovom nalogu (404).'];
    }
    return ['ok' => false, 'message' => 'OpenAI HTTP ' . $status . ($msg !== '' ? ': ' . mb_substr($msg, 0, 200) : '')];
}

function phoneCatalogAiLogFilename(): string
{
    return 'phone_catalog_ai.json';
}

function phoneCatalogAiSourceId(string $modelId): string
{
    return 'ai-' . $modelId;
}

/** @return list<string> */
function phoneCatalogAiGroups(): array
{
    return ['Ekran', 'Performanse', 'Kamere', 'Baterija i punjenje', 'Dizajn i otpornost', 'Povezivanje', 'Softver'];
}

/** @return array<string,mixed> */
function phoneCatalogAiLoadLog(): array
{
    $log = function_exists('readJsonFile') ? readJsonFile(phoneCatalogAiLogFilename()) : [];
    if (!isset($log['models']) || !is_array($log['models'])) {
        $log['models'] = [];
    }
    if (!isset($log['daily']) || !is_array($log['daily'])) {
        $log['daily'] = [];
    }
    return $log;
}

/** @param array<string,mixed> $entry */
function phoneCatalogAiRecord(string $modelId, array $entry, bool $countCall): void
{
    $log = phoneCatalogAiLoadLog();
    $log['models'][$modelId] = array_merge(['at' => date('Y-m-d H:i:s')], $entry);
    if ($countCall) {
        $day = date('Y-m-d');
        $log['daily'] = [$day => (int)($log['daily'][$day] ?? 0) + 1];
    }
    if (function_exists('writeJsonFile')) {
        writeJsonFile(phoneCatalogAiLogFilename(), $log);
    }
}

function phoneCatalogAiCallsToday(): int
{
    $log = phoneCatalogAiLoadLog();
    return (int)($log['daily'][date('Y-m-d')] ?? 0);
}

/**
 * Da li treba (ponovo) pitati AI za ovaj model.
 */
function phoneCatalogAiShouldTry(string $modelId, bool $force = false): bool
{
    if ($force) {
        return true;
    }
    $entry = phoneCatalogAiLoadLog()['models'][$modelId] ?? null;
    if (!is_array($entry)) {
        return true;
    }
    $at = strtotime((string)($entry['at'] ?? '')) ?: 0;
    $status = (string)($entry['status'] ?? '');
    if ($status === 'ok') {
        return false;
    }
    if ($status === 'unknown') {
        // AI ne prepoznaje model — ne pitaj ponovo bar 30 dana.
        return $at < time() - 30 * 86400;
    }
    // Greška (mreža, kvota…) — probaj ponovo posle 6 sati.
    return $at < time() - 6 * 3600;
}

/** @return array<string,mixed> JSON schema za strukturisan odgovor */
/**
 * AI se pita samo za telefone: ne za satove, narukvice, slušalice, tablete i opremu,
 * čak i kad su greškom upisani kao telefon.
 */
function phoneCatalogAiModelIsPhone(array $model): bool
{
    if (strtolower(trim((string)($model['device_type'] ?? ''))) === 'watch') {
        return false;
    }
    $blob = phoneCatalogFold((string)($model['name'] ?? '') . ' ' . (string)($model['official_name'] ?? '') . ' ' . (string)($model['slug'] ?? ''));
    return preg_match('/\b(watch\w*|smartwatch|sat|band|fit|gear|buds|earbuds|airpods|slusalic\w*|tab|tablet|ipad|pad|airtag|pencil|punjac\w*|maska|futrola|kabl|narukvic\w*|strap|ring)\b/u', $blob) !== 1;
}

function phoneCatalogAiSchema(): array
{
    $str = ['type' => 'string'];
    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['known', 'official_name', 'release_year', 'specs', 'highlights', 'storage_options', 'colors'],
        'properties' => [
            'known' => ['type' => 'boolean'],
            'official_name' => $str,
            'release_year' => $str,
            'specs' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'required' => ['group', 'label', 'value'],
                    'properties' => [
                        'group' => ['type' => 'string', 'enum' => phoneCatalogAiGroups()],
                        'label' => $str,
                        'value' => $str,
                    ],
                ],
            ],
            'highlights' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'required' => ['title', 'detail'],
                    'properties' => ['title' => $str, 'detail' => $str],
                ],
            ],
            'storage_options' => ['type' => 'array', 'items' => $str],
            'colors' => ['type' => 'array', 'items' => $str],
        ],
    ];
}

function phoneCatalogAiPrompt(string $brand, string $name): string
{
    return "Telefon: {$brand} {$name}\n\n"
        . "Vrati zvanične tehničke specifikacije ovog modela na srpskom jeziku (latinica).\n"
        . "Pravila:\n"
        . "- Ako ne znaš tačno o kom modelu se radi, ili model ne postoji, vrati known=false i prazne liste.\n"
        . "- Navedi samo podatke koje pouzdano znaš. Ne izmišljaj; izostavi red ako nisi siguran.\n"
        . "- specs: 15–35 redova. Grupe: Ekran (tip, dijagonala, rezolucija, osvežavanje), Performanse (čipset, CPU, GPU, RAM), "
        . "Kamere (glavna, ultraširoka, telefoto, prednja, video), Baterija i punjenje (kapacitet mAh, žično, bežično), "
        . "Dizajn i otpornost (dimenzije, težina, materijal, IP zaštita), Povezivanje (mreža, Wi-Fi, Bluetooth, NFC, USB, SIM, godina), "
        . "Softver (sistem pri izlasku).\n"
        . "- label je kratak (npr. \"Dijagonala\"), value konkretan (npr. \"6,1 inča\"). Decimalni zarez, mm, g, mAh, W.\n"
        . "- highlights: 4–6 najvažnijih stavki (title kratko, detail jedna rečenica ili prazno).\n"
        . "- storage_options: zvanični kapaciteti, format \"128GB\", \"1TB\".\n"
        . "- colors: zvanični nazivi boja na engleskom.\n"
        . "- release_year: godina izlaska (npr. \"2023\") ili prazno.";
}

/**
 * Pozovi OpenAI Chat Completions sa structured output.
 *
 * @return array{ok:bool,data?:array<string,mixed>,error?:string}
 */
function phoneCatalogAiRequest(string $brand, string $name): array
{
    if (phoneCatalogAiWebSearchEnabled()) {
        return phoneCatalogAiRequestWeb($brand, $name);
    }
    $apiKey = phoneCatalogAiApiKey();
    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'Nema OpenAI ključa (admin → Katalog telefona → AI ili .env).'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'PHP curl nije dostupan.'];
    }

    $model = phoneCatalogAiModelName();
    $body = [
        'model' => $model,
        'messages' => [
            [
                'role' => 'system',
                'content' => 'Ti si precizna baza tehničkih specifikacija mobilnih telefona. Odgovaraš isključivo JSON-om po šemi.',
            ],
            ['role' => 'user', 'content' => phoneCatalogAiPrompt($brand, $name)],
        ],
        'response_format' => [
            'type' => 'json_schema',
            'json_schema' => [
                'name' => 'phone_specs',
                'strict' => true,
                'schema' => phoneCatalogAiSchema(),
            ],
        ],
    ];
    // Reasoning modeli (o-serija, gpt-5) ne primaju temperature.
    if (preg_match('/^(o\d|gpt-5)/i', $model) !== 1) {
        $body['temperature'] = 0.1;
    }

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    if ($ch === false) {
        return ['ok' => false, 'error' => 'curl_init nije uspeo.'];
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
    ]);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['ok' => false, 'error' => 'OpenAI mreža: ' . $curlError];
    }
    $decoded = json_decode((string)$response, true);
    if ($status < 200 || $status >= 300) {
        $msg = is_array($decoded) ? (string)($decoded['error']['message'] ?? '') : '';
        return ['ok' => false, 'error' => 'OpenAI HTTP ' . $status . ($msg !== '' ? ': ' . mb_substr($msg, 0, 200) : '')];
    }
    $content = is_array($decoded) ? (string)($decoded['choices'][0]['message']['content'] ?? '') : '';
    $data = json_decode($content, true);
    if (!is_array($data)) {
        $refusal = is_array($decoded) ? (string)($decoded['choices'][0]['message']['refusal'] ?? '') : '';
        return ['ok' => false, 'error' => $refusal !== '' ? 'OpenAI odbio: ' . $refusal : 'OpenAI nije vratio ispravan JSON.'];
    }
    return ['ok' => true, 'data' => $data];
}

function phoneCatalogAiWebPrompt(string $brand, string $name): string
{
    return phoneCatalogAiPrompt($brand, $name) . "\n\n"
        . "Pre odgovora PRETRAŽI INTERNET za ovaj model, jer može biti noviji od tvog znanja. "
        . "Koristi prvenstveno zvaničnu stranicu proizvođača, zatim pouzdane tehničke sajtove. "
        . "Ako ni posle pretrage ne nađeš ovaj tačan model, vrati known=false. "
        . "Naziv iz oglasa može biti skraćen (npr. \"S25\" = \"Galaxy S25\", \"13T\" = \"Xiaomi 13T\"); u official_name upiši pun zvaničan naziv.";
}

/**
 * OpenAI Responses API sa alatom za pretragu weba + JSON šema.
 *
 * @return array{ok:bool,data?:array<string,mixed>,citations?:list<string>,web?:bool,error?:string}
 */
function phoneCatalogAiRequestWeb(string $brand, string $name): array
{
    $apiKey = phoneCatalogAiApiKey();
    if ($apiKey === '') {
        return ['ok' => false, 'error' => 'Nema OpenAI ključa (admin → Katalog telefona → AI ili .env).'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'PHP curl nije dostupan.'];
    }
    $model = phoneCatalogAiModelName();
    $base = [
        'model' => $model,
        'input' => [
            ['role' => 'system', 'content' => 'Ti si precizna baza tehničkih specifikacija mobilnih telefona. Podatke proveravaš pretragom interneta. Odgovaraš isključivo JSON-om po šemi.'],
            ['role' => 'user', 'content' => phoneCatalogAiWebPrompt($brand, $name)],
        ],
        'text' => [
            'format' => [
                'type' => 'json_schema',
                'name' => 'phone_specs',
                'strict' => true,
                'schema' => phoneCatalogAiSchema(),
            ],
        ],
    ];

    $lastError = '';
    // Novije ime alata je web_search; stariji nalozi/modeli imaju web_search_preview.
    foreach (['web_search', 'web_search_preview'] as $tool) {
        $body = $base;
        $body['tools'] = [['type' => $tool]];
        $res = phoneCatalogAiPostJson('https://api.openai.com/v1/responses', $body, $apiKey, 120);
        if (!$res['ok']) {
            $lastError = $res['error'];
            if ($res['status'] === 400 && stripos($res['error'], 'tool') !== false) {
                continue;
            }
            return ['ok' => false, 'error' => $lastError];
        }
        return phoneCatalogAiParseResponsesOutput((array)($res['json'] ?? []));
    }
    return ['ok' => false, 'error' => $lastError !== '' ? $lastError : 'Pretraga weba nije dostupna za ovaj model.'];
}


/**
 * Izvuci JSON i linkove izvora iz odgovora Responses API-ja.
 *
 * @param array<string,mixed> $json
 * @return array{ok:bool,data?:array<string,mixed>,citations?:list<string>,web?:bool,error?:string}
 */
function phoneCatalogAiParseResponsesOutput(array $json): array
{
    $res = ['json' => $json];
    $text = '';
    $citations = [];
    foreach ((array)($res['json']['output'] ?? []) as $item) {
        if (!is_array($item) || ($item['type'] ?? '') !== 'message') {
            continue;
        }
        foreach ((array)($item['content'] ?? []) as $part) {
            if (!is_array($part)) {
                continue;
            }
            if (($part['type'] ?? '') === 'refusal') {
                return ['ok' => false, 'error' => 'OpenAI odbio: ' . mb_substr((string)($part['refusal'] ?? ''), 0, 200)];
            }
            if (($part['type'] ?? '') === 'output_text') {
                $text .= (string)($part['text'] ?? '');
                foreach ((array)($part['annotations'] ?? []) as $ann) {
                    $url = is_array($ann) ? (string)($ann['url'] ?? '') : '';
                    if (str_starts_with($url, 'https://') && !in_array($url, $citations, true)) {
                        $citations[] = $url;
                    }
                }
            }
        }
    }
    $data = json_decode($text, true);
    if (!is_array($data) && preg_match('/\{.*\}/su', $text, $m) === 1) {
        $data = json_decode($m[0], true);
    }
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'OpenAI (pretraga) nije vratio ispravan JSON.'];
    }
    return ['ok' => true, 'data' => $data, 'citations' => array_slice($citations, 0, 8), 'web' => true];
}

/** @return array{ok:bool,status:int,json?:array<string,mixed>,error:string} */
function phoneCatalogAiPostJson(string $url, array $body, string $apiKey, int $timeout): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'status' => 0, 'error' => 'curl_init nije uspeo.'];
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey],
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
    ]);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
        return ['ok' => false, 'status' => 0, 'error' => 'OpenAI mreža: ' . $curlError];
    }
    $json = json_decode((string)$response, true);
    if ($status < 200 || $status >= 300) {
        $msg = is_array($json) ? (string)($json['error']['message'] ?? '') : '';
        return ['ok' => false, 'status' => $status, 'error' => 'OpenAI HTTP ' . $status . ($msg !== '' ? ': ' . mb_substr($msg, 0, 240) : '')];
    }
    return ['ok' => true, 'status' => $status, 'json' => is_array($json) ? $json : [], 'error' => ''];
}

function phoneCatalogAiClean(string $value, int $max): string
{
    $value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');
    return mb_substr($value, 0, $max);
}

/**
 * Pretvori AI odgovor u redove kataloga. Prazno ako odgovor nije upotrebljiv.
 *
 * @param array<string,mixed> $data
 * @return array{specs:list<array<string,string>>,highlights:list<array<string,string>>,variants:list<array<string,string>>,colors:list<string>,official_name:string}|null
 */
function phoneCatalogAiBuildRows(array $data, string $sourceId): ?array
{
    if (empty($data['known'])) {
        return null;
    }
    $groups = array_flip(phoneCatalogAiGroups());
    $specs = [];
    $seen = [];
    foreach ((array)($data['specs'] ?? []) as $row) {
        if (!is_array($row)) {
            continue;
        }
        $group = (string)($row['group'] ?? '');
        $label = phoneCatalogAiClean((string)($row['label'] ?? ''), 60);
        $value = phoneCatalogAiClean((string)($row['value'] ?? ''), 240);
        if (!isset($groups[$group]) || $label === '' || $value === '') {
            continue;
        }
        $lv = mb_strtolower($value);
        if (in_array($lv, ['nepoznato', 'n/a', 'nije poznato', '-', '—', 'unknown'], true)) {
            continue;
        }
        $key = $group . '|' . mb_strtolower($label);
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $specs[] = ['group' => $group, 'label' => $label, 'value' => $value, 'source_id' => $sourceId];
        if (count($specs) >= 45) {
            break;
        }
    }
    $year = trim((string)($data['release_year'] ?? ''));
    if (preg_match('/^(19|20)\d{2}$/', $year) === 1 && !isset($seen['Povezivanje|godina'])) {
        $specs[] = ['group' => 'Povezivanje', 'label' => 'Godina', 'value' => $year, 'source_id' => $sourceId];
    }
    if (count($specs) < 3) {
        return null;
    }

    $highlights = [];
    foreach ((array)($data['highlights'] ?? []) as $row) {
        if (!is_array($row)) {
            continue;
        }
        $title = phoneCatalogAiClean((string)($row['title'] ?? ''), 60);
        if ($title === '') {
            continue;
        }
        $highlights[] = [
            'title' => $title,
            'detail' => phoneCatalogAiClean((string)($row['detail'] ?? ''), 120),
            'source_id' => $sourceId,
        ];
        if (count($highlights) >= 6) {
            break;
        }
    }

    $variants = [];
    foreach ((array)($data['storage_options'] ?? []) as $raw) {
        $storage = phoneCatalogNormalizeStorage((string)$raw);
        if ($storage === '' || isset($variants[$storage])) {
            continue;
        }
        $variants[$storage] = ['id' => strtolower($storage), 'storage' => $storage, 'source_id' => $sourceId];
    }

    $colors = [];
    foreach ((array)($data['colors'] ?? []) as $raw) {
        $color = phoneCatalogAiClean((string)$raw, 40);
        if ($color !== '' && !in_array($color, $colors, true)) {
            $colors[] = $color;
        }
        if (count($colors) >= 12) {
            break;
        }
    }

    return [
        'specs' => $specs,
        'highlights' => $highlights,
        'variants' => array_values($variants),
        'colors' => $colors,
        'official_name' => phoneCatalogAiClean((string)($data['official_name'] ?? ''), 80),
    ];
}

/**
 * Popuni specifikacije jednog modela preko OpenAI.
 *
 * @param callable|null $fetcher test zamena za phoneCatalogAiRequest(brand, name)
 * @return array{ok:bool,status:string,error?:string,specs?:int}
 */
function phoneCatalogAiEnrichModel(string $modelId, bool $force = false, ?callable $fetcher = null): array
{
    $model = phoneCatalogModel($modelId);
    if ($model === null) {
        return ['ok' => false, 'status' => 'missing', 'error' => 'Model nije u katalogu.'];
    }
    if (!phoneCatalogAiModelIsPhone($model)) {
        return ['ok' => true, 'status' => 'not_phone'];
    }
    $sourceId = phoneCatalogAiSourceId($modelId);
    $hasOtherSpecs = false;
    foreach ($model['specs'] as $row) {
        if ((string)$row['source_id'] !== $sourceId) {
            $hasOtherSpecs = true;
            break;
        }
    }
    if ($hasOtherSpecs) {
        return ['ok' => true, 'status' => 'has_specs'];
    }
    if ($model['specs'] !== [] && !$force) {
        return ['ok' => true, 'status' => 'has_specs'];
    }
    if ($fetcher === null && !phoneCatalogAiEnabled()) {
        return ['ok' => false, 'status' => 'disabled', 'error' => 'AI nije uključen: unesi ključ u admin → AI specifikacije.'];
    }
    if (!phoneCatalogAiShouldTry($modelId, $force)) {
        return ['ok' => true, 'status' => 'skipped_recent'];
    }
    if ($fetcher === null && phoneCatalogAiCallsToday() >= phoneCatalogAiDailyLimit()) {
        return ['ok' => false, 'status' => 'daily_limit', 'error' => 'Dnevni limit AI poziva je dostignut.'];
    }

    $result = $fetcher !== null
        ? $fetcher((string)$model['brand'], (string)$model['name'])
        : phoneCatalogAiRequest((string)$model['brand'], (string)$model['name']);
    if (empty($result['ok']) || !is_array($result['data'] ?? null)) {
        $error = (string)($result['error'] ?? 'Nepoznata greška.');
        phoneCatalogAiRecord($modelId, ['status' => 'failed', 'error' => $error], true);
        return ['ok' => false, 'status' => 'failed', 'error' => $error];
    }

    $web = !empty($result['web']);
    $rows = phoneCatalogAiBuildRows($result['data'], $sourceId);
    if ($rows === null) {
        phoneCatalogAiRecord($modelId, [
            'status' => 'unknown',
            'error' => $web ? 'AI ne nalazi model ni pretragom weba.' : 'AI ne prepoznaje model (bez pretrage weba).',
            'web' => $web,
            'label' => (string)$model['brand'] . ' ' . (string)$model['name'],
        ], true);
        return ['ok' => true, 'status' => 'unknown'];
    }
    $rows['citations'] = array_values(array_filter((array)($result['citations'] ?? []), 'is_string'));
    $rows['web'] = $web;

    $write = phoneCatalogAiWriteRows($modelId, $rows);
    if (empty($write['ok'])) {
        phoneCatalogAiRecord($modelId, ['status' => 'failed', 'error' => (string)($write['error'] ?? '')], true);
        return ['ok' => false, 'status' => 'failed', 'error' => (string)($write['error'] ?? '')];
    }
    phoneCatalogAiRecord($modelId, ['status' => 'ok', 'specs' => count($rows['specs']), 'model' => phoneCatalogAiModelName(), 'web' => $web], true);
    return ['ok' => true, 'status' => 'ok', 'specs' => count($rows['specs'])];
}

/**
 * Upisi AI redove u sirovi katalog i sačuvaj.
 *
 * @param array<string,mixed> $rows
 * @return array{ok:bool,error?:string}
 */
function phoneCatalogAiWriteRows(string $modelId, array $rows): array
{
    $raw = phoneCatalogLoadRawDocument();
    $sourceId = phoneCatalogAiSourceId($modelId);
    $found = false;
    $label = $modelId;
    foreach ($raw['models'] as &$model) {
        if (!is_array($model) || (string)($model['id'] ?? '') !== $modelId) {
            continue;
        }
        $found = true;
        $label = trim((string)($model['brand'] ?? '') . ' ' . (string)($model['name'] ?? ''));
        $keep = static fn(array $list): array => array_values(array_filter(
            $list,
            static fn($row): bool => is_array($row) && (string)($row['source_id'] ?? '') !== $sourceId
        ));
        $model['specs'] = array_merge($keep((array)($model['specs'] ?? [])), $rows['specs']);
        $highlights = $keep((array)($model['highlights'] ?? []));
        $model['highlights'] = $highlights !== [] ? $highlights : $rows['highlights'];
        $variants = $keep((array)($model['variants'] ?? []));
        $model['variants'] = $variants !== [] ? $variants : $rows['variants'];
        if (empty($model['colors'])) {
            $model['colors'] = $rows['colors'];
        }
        $ids = array_map('strval', (array)($model['source_ids'] ?? []));
        if (!in_array($sourceId, $ids, true)) {
            $ids[] = $sourceId;
        }
        $model['source_ids'] = $ids;
        if (trim((string)($model['official_name'] ?? '')) === '' && $rows['official_name'] !== '') {
            $model['official_name'] = $rows['official_name'];
        }
        if (empty($model['device_type'])) {
            $model['device_type'] = 'phone';
        }
    }
    unset($model);
    if (!$found) {
        return ['ok' => false, 'error' => 'Model nije pronađen u dokumentu kataloga.'];
    }

    $raw['sources'] = array_values(array_filter(
        (array)($raw['sources'] ?? []),
        static fn($s): bool => is_array($s) && (string)($s['id'] ?? '') !== $sourceId
    ));
    $citations = array_values(array_filter((array)($rows['citations'] ?? []), static fn($u): bool => is_string($u) && str_starts_with($u, 'https://')));
    $hosts = [];
    foreach ($citations as $url) {
        $host = (string)parse_url($url, PHP_URL_HOST);
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        if ($host !== '' && !in_array($host, $hosts, true)) {
            $hosts[] = $host;
        }
    }
    $note = 'Automatski generisano veštačkom inteligencijom, nije ručno provereno. Moguće su greške — proveri kod prodavca pre kupovine.';
    if ($hosts !== []) {
        $note .= ' Pretraženi izvori: ' . implode(', ', array_slice($hosts, 0, 5)) . '.';
    }
    $raw['sources'][] = [
        'id' => $sourceId,
        'kind' => 'ai',
        'publisher' => 'OpenAI (' . phoneCatalogAiModelName() . (!empty($rows['web']) ? ' + pretraga weba' : '') . ')',
        'title' => 'AI specifikacije: ' . $label,
        'url' => $citations[0] ?? 'https://platform.openai.com/docs/models',
        'retrieved_at' => date('Y-m-d'),
        'note' => $note,
    ];

    $normalized = phoneCatalogNormalizeBundle($raw);
    if (empty($normalized['ok'])) {
        return ['ok' => false, 'error' => implode('; ', array_slice($normalized['errors'] ?? [], 0, 3))];
    }
    phoneCatalogWriteBundle($normalized);
    return ['ok' => true];
}

/** Izmeni samo polja veze jednog oglasa, bez ponovnog čuvanja celog oglasa. */
function phoneCatalogAiPatchAdLink(int $adId, array $match, string $method): bool
{
    $ads = readJsonFile('ads.json');
    $changed = false;
    foreach ($ads as &$ad) {
        if ((int)($ad['id'] ?? 0) !== $adId) {
            continue;
        }
        $ad['phone_model_id'] = $match['model_id'];
        $ad['phone_variant_id'] = $match['variant_id'] ?? null;
        $ad['phone_storage_norm'] = $match['storage'] ?? ($ad['phone_storage_norm'] ?? null);
        $ad['phone_model_link'] = [
            'method' => $method,
            'confidence' => 'exact',
            'at' => date('Y-m-d H:i:s'),
            'model_id' => $match['model_id'],
            'variant_id' => $match['variant_id'] ?? null,
            'alias' => $match['alias'] ?? null,
        ];
        $changed = true;
        break;
    }
    unset($ad);
    if ($changed) {
        writeJsonFile('ads.json', $ads);
    }
    return $changed;
}

/**
 * Poveži oglas sa katalogom (napravi model ako ga nema). Vraća model_id ili null.
 */
function phoneCatalogAutoLinkAd(array $ad): ?string
{
    if (!phoneCatalogAdIsCatalogEligible($ad)) {
        return null;
    }
    $existing = trim((string)($ad['phone_model_id'] ?? ''));
    if ($existing !== '' && phoneCatalogModel($existing) !== null) {
        return $existing;
    }
    $brand = trim((string)($ad['brand'] ?? ''));
    $modelRaw = trim((string)($ad['model'] ?? ''));
    if ($brand === '' || $modelRaw === '' || phoneCatalogFold($brand) === 'ostalo') {
        return null;
    }

    $match = phoneCatalogMatchAd($ad);
    if (($match['status'] ?? '') === 'unmatched' && function_exists('phoneCatalogCleanModelName')) {
        // „S25 12/256gb Dual Sim Novo“ → model „Galaxy S25“ (napravi ga ili mu dodaj alias).
        $clean = phoneCatalogCleanModelName($brand, $modelRaw);
        if ($clean === null) {
            return null;
        }
        $raw = phoneCatalogLoadRawDocument();
        $device = strtolower(trim((string)($ad['device_type'] ?? ''))) ?: 'phone';
        if (phoneCatalogEnsureModelInRaw($raw, $brand, $clean, $modelRaw, $device) === null) {
            return null;
        }
        $normalized = phoneCatalogNormalizeBundle($raw);
        if (empty($normalized['ok'])) {
            return null;
        }
        phoneCatalogWriteBundle($normalized);
        $match = phoneCatalogMatchAd($ad);
    }
    if (($match['status'] ?? '') !== 'linked' || empty($match['model_id'])) {
        return null;
    }
    phoneCatalogAiPatchAdLink((int)($ad['id'] ?? 0), $match, 'auto');
    return (string)$match['model_id'];
}

/**
 * Glavni hook posle objave oglasa: veza + AI specifikacije.
 *
 * @return array{model_id:?string,ai:?array<string,mixed>}
 */
function phoneCatalogAutoHandleAd(int $adId, ?callable $fetcher = null): array
{
    $ad = getAdById($adId);
    if (!is_array($ad)) {
        return ['model_id' => null, 'ai' => null];
    }
    $modelId = phoneCatalogAutoLinkAd($ad);
    $ai = null;
    if ($modelId !== null && ($fetcher !== null || phoneCatalogAiEnabled())) {
        $ai = phoneCatalogAiEnrichModel($modelId, false, $fetcher);
    }
    return ['model_id' => $modelId, 'ai' => $ai];
}

/**
 * Pokreni hook posle slanja odgovora korisniku (PHP-FPM), da objava oglasa
 * ne čeka OpenAI.
 */
function phoneCatalogAutoDefer(int $adId): void
{
    if ($adId <= 0) {
        return;
    }
    $flag = strtolower(trim((string)(function_exists('envValue') ? envValue('PHONE_CATALOG_AUTO', 'true') : 'true')));
    if (in_array($flag, ['0', 'false', 'no', 'off'], true)) {
        return;
    }
    register_shutdown_function(static function () use ($adId): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }
        ignore_user_abort(true);
        @set_time_limit(120);
        try {
            phoneCatalogAutoHandleAd($adId);
        } catch (Throwable $e) {
            error_log('phone_catalog_ai: ' . $e->getMessage());
        }
    });
}

/**
 * Masovno: napravi modele za sve oglase, poveži ih i popuni specifikacije.
 *
 * @return array<string,mixed>
 */
function phoneCatalogAiBackfill(int $limit = 10, bool $apply = false, bool $force = false, ?callable $fetcher = null, ?callable $progress = null): array
{
    $report = [
        'models_added' => 0,
        'ads_linked' => 0,
        'candidates' => 0,
        'filled' => 0,
        'unknown' => 0,
        'failed' => 0,
        'skipped' => 0,
        'errors' => [],
        'remaining' => 0,
    ];

    if ($apply) {
        $add = phoneCatalogAddModelsFromAds([], true, false);
        $report['models_added'] = (int)($add['summary']['added'] ?? 0);
        phoneCatalogResetCache();
        foreach (getAllAds() as $ad) {
            if (!is_array($ad) || trim((string)($ad['phone_model_id'] ?? '')) !== '') {
                continue;
            }
            $method = is_array($ad['phone_model_link'] ?? null) ? (string)($ad['phone_model_link']['method'] ?? '') : '';
            // 'cleanup' = veza skinuta pri čišćenju (prljav naziv) — sada se pravi čist model.
            if (!in_array($method, ['', 'manual', 'cleanup'], true)) {
                continue;
            }
            if (phoneCatalogAutoLinkAd($ad) !== null) {
                $report['ads_linked']++;
            }
        }
    }

    // Modeli bez specifikacija, najpre oni sa najviše oglasa.
    $offers = phoneCatalogOffersByModel();
    $queue = [];
    foreach (phoneCatalogModels() as $model) {
        if (!phoneCatalogAiModelIsPhone($model)) {
            continue;
        }
        if ($model['specs'] !== [] && !$force) {
            continue;
        }
        $queue[] = ['id' => $model['id'], 'n' => count($offers[$model['id']] ?? [])];
    }
    usort($queue, static fn(array $a, array $b): int => $b['n'] <=> $a['n']);
    $report['candidates'] = count($queue);

    if (!$apply) {
        $report['remaining'] = count($queue);
        $report['preview'] = array_slice(array_column($queue, 'id'), 0, 40);
        return $report;
    }

    $done = 0;
    foreach ($queue as $item) {
        if ($done >= $limit) {
            break;
        }
        if ($progress !== null) {
            $progress($report, (string)$item['id']);
        }
        $res = phoneCatalogAiEnrichModel((string)$item['id'], $force, $fetcher);
        $status = (string)($res['status'] ?? '');
        if ($status === 'ok') {
            $report['filled']++;
            $done++;
        } elseif ($status === 'unknown') {
            $report['unknown']++;
            $done++;
        } elseif ($status === 'failed') {
            $report['failed']++;
            $done++;
            if (count($report['errors']) < 5) {
                $report['errors'][] = $item['id'] . ': ' . (string)($res['error'] ?? '');
            }
        } elseif ($status === 'daily_limit' || $status === 'disabled') {
            $report['errors'][] = (string)($res['error'] ?? $status);
            break;
        } else {
            $report['skipped']++;
        }
    }
    $remaining = 0;
    foreach (phoneCatalogModels() as $model) {
        if ($model['specs'] === [] && phoneCatalogAiModelIsPhone($model)) {
            $remaining++;
        }
    }
    $report['remaining'] = $remaining;
    return $report;
}

/** Status pozadinskog posla iz admina. @return array<string,mixed> */
function phoneCatalogAiJob(): array
{
    $job = phoneCatalogAiLoadLog()['job'] ?? [];
    if (!is_array($job)) {
        return [];
    }
    // Posao koji se ne javlja 20 min smatra se prekinutim (restart PHP-a…).
    if (($job['status'] ?? '') === 'running' && (strtotime((string)($job['heartbeat'] ?? '')) ?: 0) < time() - 1200) {
        $job['status'] = 'stopped';
    }
    return $job;
}

/** @param array<string,mixed> $job */
function phoneCatalogAiSaveJob(array $job): void
{
    $log = phoneCatalogAiLoadLog();
    $log['job'] = $job;
    writeJsonFile(phoneCatalogAiLogFilename(), $log);
}

/**
 * Pokreni popunjavanje u pozadini: odgovor ide odmah, rad se nastavlja posle
 * fastcgi_finish_request (PHP-FPM). Vraća false ako posao već radi.
 */
function phoneCatalogAiStartBackgroundFill(int $limit): bool
{
    if ((phoneCatalogAiJob()['status'] ?? '') === 'running') {
        return false;
    }
    $limit = max(1, min(1000, $limit));
    $job = [
        'status' => 'running',
        'started_at' => date('Y-m-d H:i:s'),
        'heartbeat' => date('Y-m-d H:i:s'),
        'limit' => $limit,
        'current' => '',
        'report' => null,
    ];
    phoneCatalogAiSaveJob($job);

    register_shutdown_function(static function () use ($limit, $job): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }
        ignore_user_abort(true);
        @set_time_limit(0);
        try {
            $report = phoneCatalogAiBackfill($limit, true, false, null, static function (array $partial, string $modelId) use (&$job): void {
                $job['heartbeat'] = date('Y-m-d H:i:s');
                $job['current'] = $modelId;
                $job['report'] = $partial;
                phoneCatalogAiSaveJob($job);
            });
            $job['status'] = 'done';
            $job['report'] = $report;
        } catch (Throwable $e) {
            $job['status'] = 'failed';
            $job['error'] = mb_substr($e->getMessage(), 0, 300);
            error_log('phone_catalog_ai job: ' . $e->getMessage());
        }
        $job['current'] = '';
        $job['finished_at'] = date('Y-m-d H:i:s');
        $job['heartbeat'] = date('Y-m-d H:i:s');
        phoneCatalogAiSaveJob($job);
    });
    return true;
}

/**
 * Modeli koje AI nije prepoznao (iz evidencije).
 *
 * @return list<array{id:string,label:string,at:string,web:bool,error:string}>
 */
function phoneCatalogAiUnknownModels(): array
{
    $out = [];
    foreach (phoneCatalogAiLoadLog()['models'] as $id => $entry) {
        if (!is_array($entry) || !in_array((string)($entry['status'] ?? ''), ['unknown', 'failed'], true)) {
            continue;
        }
        $model = phoneCatalogModel((string)$id);
        if ($model === null || $model['specs'] !== []) {
            continue;
        }
        $out[] = [
            'id' => (string)$id,
            'label' => $model['brand'] . ' ' . $model['name'],
            'at' => (string)($entry['at'] ?? ''),
            'web' => !empty($entry['web']),
            'status' => (string)($entry['status'] ?? ''),
            'error' => (string)($entry['error'] ?? ''),
        ];
    }
    usort($out, static fn(array $a, array $b): int => strcmp($b['at'], $a['at']));
    return $out;
}

/** Zaboravi „ne zna“ i greške, da se ti modeli ponovo pitaju. Vraća broj. */
function phoneCatalogAiResetUnknown(): int
{
    $log = phoneCatalogAiLoadLog();
    $n = 0;
    foreach ($log['models'] as $id => $entry) {
        if (is_array($entry) && in_array((string)($entry['status'] ?? ''), ['unknown', 'failed'], true)) {
            unset($log['models'][$id]);
            $n++;
        }
    }
    if ($n > 0) {
        writeJsonFile(phoneCatalogAiLogFilename(), $log);
    }
    return $n;
}
