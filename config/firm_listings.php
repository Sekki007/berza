<?php

declare(strict_types=1);

/**
 * Javni imenik firmi (servisi i prodavnice telefona) iz otvorenih podataka.
 *
 * Ovo NISU korisnički nalozi. To su zapisi „nepotvrđene firme“ koje admin
 * odobri pre prikaza. Firma može da preuzme profil (registracija + zahtev),
 * a svako može da zatraži uklanjanje (zapis se odmah sakriva).
 *
 * Izvori:
 *  - OpenStreetMap (Overpass API), licenca ODbL — uz navod „© OpenStreetMap“
 *  - ručni unos u adminu
 *  - CSV uvoz (spisak koji imaš pravo da koristiš, npr. iz APR-a)
 *
 * Statusi: pending (čeka odobrenje), approved (javno), hidden (sakriveno),
 * removal_requested (traženo uklanjanje — sakriveno), claimed (preuzeto).
 */

function firmListingsFilename(): string
{
    return 'firm_listings.json';
}

function firmImportStateFilename(): string
{
    return 'firm_import_state.json';
}

/** @return list<array<string,mixed>> */
function firmListingsAll(): array
{
    $rows = readJsonFile(firmListingsFilename());
    return array_values(array_filter($rows, 'is_array'));
}

/** @param list<array<string,mixed>> $rows */
function firmListingsSave(array $rows): void
{
    writeJsonFile(firmListingsFilename(), array_values($rows));
}

function firmListingStatuses(): array
{
    return [
        'pending' => 'Čeka odobrenje',
        'approved' => 'Odobreno',
        'hidden' => 'Sakriveno',
        'removal_requested' => 'Traženo uklanjanje',
        'claimed' => 'Preuzeto',
    ];
}

function firmListingKindLabel(string $kind): string
{
    return match ($kind) {
        'service' => 'Servis telefona',
        'shop' => 'Prodavnica telefona',
        'both' => 'Prodaja i servis',
        default => 'Firma',
    };
}

/** Ključ za poređenje naziva: „GSM Servis Mobi-Fix d.o.o.“ → „gsm servis mobi fix“. */
function firmNameKey(string $name): string
{
    $key = mb_strtolower(firmToLatin(trim($name)));
    $key = strtr($key, ['š' => 's', 'đ' => 'dj', 'č' => 'c', 'ć' => 'c', 'ž' => 'z']);
    $key = preg_replace('/\b(doo|d\s*o\s*o|szr|str|sur|pr|preduzetnik)\b/u', ' ', $key) ?? $key;
    $key = preg_replace('/[^a-z0-9]+/u', ' ', $key) ?? $key;
    $key = preg_replace('/\b(doo|d o o|szr|str|sur|pr)\b/u', ' ', $key) ?? $key;
    return trim(preg_replace('/\s+/u', ' ', $key) ?? $key);
}

/** Latinica → ćirilica (za nazive gradova u OpenStreetMap-u). */
function firmToCyrillic(string $latin): string
{
    $pairs = [
        'Lj' => 'Љ', 'LJ' => 'Љ', 'lj' => 'љ', 'Nj' => 'Њ', 'NJ' => 'Њ', 'nj' => 'њ', 'Dž' => 'Џ', 'DŽ' => 'Џ', 'dž' => 'џ',
        'A' => 'А', 'B' => 'Б', 'V' => 'В', 'G' => 'Г', 'D' => 'Д', 'Đ' => 'Ђ', 'E' => 'Е', 'Ž' => 'Ж', 'Z' => 'З', 'I' => 'И',
        'J' => 'Ј', 'K' => 'К', 'L' => 'Л', 'M' => 'М', 'N' => 'Н', 'O' => 'О', 'P' => 'П', 'R' => 'Р', 'S' => 'С', 'T' => 'Т',
        'Ć' => 'Ћ', 'U' => 'У', 'F' => 'Ф', 'H' => 'Х', 'C' => 'Ц', 'Č' => 'Ч', 'Š' => 'Ш',
        'a' => 'а', 'b' => 'б', 'v' => 'в', 'g' => 'г', 'd' => 'д', 'đ' => 'ђ', 'e' => 'е', 'ž' => 'ж', 'z' => 'з', 'i' => 'и',
        'j' => 'ј', 'k' => 'к', 'l' => 'л', 'm' => 'м', 'n' => 'н', 'o' => 'о', 'p' => 'п', 'r' => 'р', 's' => 'с', 't' => 'т',
        'ć' => 'ћ', 'u' => 'у', 'f' => 'ф', 'h' => 'х', 'c' => 'ц', 'č' => 'ч', 'š' => 'ш',
    ];
    return strtr($latin, $pairs);
}

/** Ćirilica → latinica. */
function firmToLatin(string $text): string
{
    $pairs = [
        'Љ' => 'Lj', 'Њ' => 'Nj', 'Џ' => 'Dž', 'љ' => 'lj', 'њ' => 'nj', 'џ' => 'dž',
        'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Ђ' => 'Đ', 'Е' => 'E', 'Ж' => 'Ž', 'З' => 'Z', 'И' => 'I',
        'Ј' => 'J', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N', 'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T',
        'Ћ' => 'Ć', 'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'C', 'Ч' => 'Č', 'Ш' => 'Š',
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'ђ' => 'đ', 'е' => 'e', 'ж' => 'ž', 'з' => 'z', 'и' => 'i',
        'ј' => 'j', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't',
        'ћ' => 'ć', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c', 'ч' => 'č', 'ш' => 'š',
    ];
    return strtr($text, $pairs);
}

/**
 * Redosled gradova za dnevni uvoz: veći gradovi prvo, zatim ostali gradovi iz
 * podešavanja sajta.
 *
 * @return list<string>
 */
function firmImportCityQueue(): array
{
    $base = [
        'Beograd', 'Novi Sad', 'Niš', 'Kragujevac', 'Subotica', 'Zrenjanin', 'Pančevo', 'Čačak', 'Kraljevo', 'Novi Pazar',
        'Smederevo', 'Leskovac', 'Kruševac', 'Valjevo', 'Vranje', 'Šabac', 'Užice', 'Sombor', 'Požarevac', 'Pirot',
        'Zaječar', 'Kikinda', 'Sremska Mitrovica', 'Jagodina', 'Vršac', 'Bor', 'Prokuplje', 'Loznica', 'Inđija', 'Ruma',
        'Stara Pazova', 'Bačka Palanka', 'Vrbas', 'Paraćin', 'Ćuprija', 'Aranđelovac', 'Gornji Milanovac', 'Obrenovac',
        'Lazarevac', 'Mladenovac', 'Negotin', 'Knjaževac', 'Aleksinac', 'Trstenik', 'Vrnjačka Banja', 'Prijepolje',
        'Sjenica', 'Tutin', 'Ivanjica', 'Požega', 'Arilje', 'Bečej', 'Senta', 'Kanjiža', 'Apatin', 'Temerin', 'Šid',
        'Bujanovac', 'Preševo', 'Surdulica', 'Smederevska Palanka', 'Velika Plana', 'Kovin', 'Kula', 'Despotovac',
        'Svilajnac', 'Ub', 'Lebane', 'Vlasotince', 'Raška', 'Novi Bečej', 'Bela Crkva', 'Priboj', 'Nova Varoš',
    ];
    $out = [];
    // Veći gradovi prvo, pa ostali gradovi iz podešavanja sajta.
    foreach (array_merge($base, function_exists('directoryCities') ? directoryCities() : []) as $city) {
        $city = trim((string)$city);
        if ($city !== '' && !in_array($city, $out, true)) {
            $out[] = $city;
        }
    }
    return $out;
}

/** @return array{done:array<string,array<string,mixed>>} */
function firmImportState(): array
{
    $state = readJsonFile(firmImportStateFilename());
    if (!isset($state['done']) || !is_array($state['done'])) {
        $state['done'] = [];
    }
    return $state;
}

function firmImportNextCity(): ?string
{
    $done = firmImportState()['done'];
    foreach (firmImportCityQueue() as $city) {
        if (!isset($done[$city])) {
            return $city;
        }
    }
    return null;
}

function firmOverpassUrl(): string
{
    $url = trim((string)(function_exists('envValue') ? envValue('FIRM_OVERPASS_URL', '') : ''));
    return $url !== '' ? $url : 'https://overpass-api.de/api/interpreter';
}

function firmOverpassQuery(string $city): string
{
    $lat = str_replace('"', '', $city);
    $cyr = firmToCyrillic($lat);
    return '[out:json][timeout:60];'
        . '('
        . 'area["boundary"="administrative"]["name"="' . $cyr . '"];'
        . 'area["boundary"="administrative"]["name:sr-Latn"="' . $lat . '"];'
        . ')->.a;'
        . '('
        . 'nwr["shop"="mobile_phone"](area.a);'
        . 'nwr["craft"="electronics_repair"](area.a);'
        . 'nwr["shop"="electronics_repair"](area.a);'
        . 'nwr["repair"~"phone"](area.a);'
        . 'nwr["service:mobile_phone:repair"="yes"](area.a);'
        . ');'
        . 'out center tags;';
}

/** @return array{ok:bool,elements?:list<array<string,mixed>>,error?:string} */
function firmOverpassFetch(string $city): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'PHP curl nije dostupan.'];
    }
    $ch = curl_init(firmOverpassUrl());
    if ($ch === false) {
        return ['ok' => false, 'error' => 'curl_init nije uspeo.'];
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_USERAGENT => 'firm-directory-import/1.0',
        CURLOPT_POSTFIELDS => http_build_query(['data' => firmOverpassQuery($city)]),
    ]);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
        return ['ok' => false, 'error' => 'Mreža: ' . $error];
    }
    if ($status !== 200) {
        return ['ok' => false, 'error' => 'OpenStreetMap (Overpass) HTTP ' . $status . ($status === 429 ? ' — previše zahteva, probaj kasnije' : '')];
    }
    $json = json_decode((string)$response, true);
    if (!is_array($json) || !isset($json['elements']) || !is_array($json['elements'])) {
        return ['ok' => false, 'error' => 'Overpass nije vratio ispravan JSON.'];
    }
    return ['ok' => true, 'elements' => array_values(array_filter($json['elements'], 'is_array'))];
}

/**
 * OSM element → zapis firme. Null ako nema naziv ili nije vezano za telefone.
 *
 * @param array<string,mixed> $el
 * @return array<string,mixed>|null
 */
function firmListingFromOsm(array $el, string $city): ?array
{
    $tags = is_array($el['tags'] ?? null) ? $el['tags'] : [];
    $name = trim((string)($tags['name:sr-Latn'] ?? $tags['name'] ?? ''));
    if ($name === '') {
        return null;
    }
    $name = firmToLatin($name);
    $isShop = ($tags['shop'] ?? '') === 'mobile_phone';
    $repairTags = ($tags['craft'] ?? '') === 'electronics_repair'
        || ($tags['shop'] ?? '') === 'electronics_repair'
        || str_contains((string)($tags['repair'] ?? ''), 'phone')
        || ($tags['service:mobile_phone:repair'] ?? '') === 'yes';
    if (!$isShop) {
        // Servis elektronike je u imeniku samo ako je vezan za telefone.
        $hint = mb_strtolower($name . ' ' . (string)($tags['electronics_repair'] ?? '') . ' ' . (string)($tags['repair'] ?? '') . ' ' . (string)($tags['description'] ?? ''));
        $phoneRelated = ($tags['service:mobile_phone:repair'] ?? '') === 'yes'
            || str_contains((string)($tags['repair'] ?? ''), 'phone')
            || preg_match('/(mobil|telefon|phone|gsm|iphone|samsung|smartphone|ekran|мобил|телефон)/u', $hint) === 1;
        if (!$repairTags || !$phoneRelated) {
            return null;
        }
    }
    $kind = $isShop ? ($repairTags ? 'both' : 'shop') : 'service';

    $street = firmToLatin(trim((string)($tags['addr:street'] ?? '')));
    $number = trim((string)($tags['addr:housenumber'] ?? ''));
    $address = trim($street . ($number !== '' ? ' ' . $number : ''));

    $phone = trim((string)($tags['phone'] ?? $tags['contact:phone'] ?? $tags['contact:mobile'] ?? $tags['mobile'] ?? ''));
    if (str_contains($phone, ';')) {
        $phone = trim(explode(';', $phone)[0]);
    }
    $website = trim((string)($tags['website'] ?? $tags['contact:website'] ?? ''));
    if ($website !== '' && preg_match('#^https?://#i', $website) !== 1) {
        $website = 'https://' . ltrim($website, '/');
    }
    if ($website !== '' && filter_var($website, FILTER_VALIDATE_URL) === false) {
        $website = '';
    }

    $type = (string)($el['type'] ?? 'node');
    $osmId = (string)($el['id'] ?? '');
    $lat = $el['lat'] ?? ($el['center']['lat'] ?? null);
    $lon = $el['lon'] ?? ($el['center']['lon'] ?? null);

    return [
        'name' => mb_substr($name, 0, 120),
        'kind' => $kind,
        'city' => $city,
        'address' => mb_substr($address, 0, 160),
        'phone' => mb_substr($phone, 0, 40),
        'website' => mb_substr($website, 0, 200),
        'opening_hours' => mb_substr(trim((string)($tags['opening_hours'] ?? '')), 0, 160),
        'lat' => is_numeric($lat) ? (float)$lat : null,
        'lon' => is_numeric($lon) ? (float)$lon : null,
        'source' => 'osm',
        'source_ref' => $osmId !== '' ? $type . '/' . $osmId : '',
    ];
}

/**
 * Da li već postoji (u imeniku ili kao registrovana firma) — po izvoru ili nazivu u gradu.
 *
 * @param list<array<string,mixed>> $existing
 */
function firmListingIsDuplicate(array $candidate, array $existing): bool
{
    $ref = (string)($candidate['source_ref'] ?? '');
    $key = firmNameKey((string)$candidate['name']);
    $citySlug = citySlug((string)$candidate['city']);
    foreach ($existing as $row) {
        if ($ref !== '' && (string)($row['source_ref'] ?? '') === $ref) {
            return true;
        }
        if ($key !== '' && firmNameKey((string)($row['name'] ?? '')) === $key && citySlug((string)($row['city'] ?? '')) === $citySlug) {
            return true;
        }
    }
    if (function_exists('listDirectoryServices') && function_exists('directoryServiceName')) {
        foreach (listDirectoryServices((string)$candidate['city']) as $user) {
            if ($key !== '' && firmNameKey(directoryServiceName($user)) === $key) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Dodaj kandidate kao „čeka odobrenje“.
 *
 * @param list<array<string,mixed>> $candidates
 * @return array{added:int,duplicates:int,ids:list<int>}
 */
function firmListingsAddCandidates(array $candidates, bool $apply, string $status = 'pending'): array
{
    $rows = firmListingsAll();
    $maxId = 0;
    foreach ($rows as $row) {
        $maxId = max($maxId, (int)($row['id'] ?? 0));
    }
    $added = 0;
    $dupes = 0;
    $ids = [];
    foreach ($candidates as $cand) {
        if (firmListingIsDuplicate($cand, $rows)) {
            $dupes++;
            continue;
        }
        $maxId++;
        $row = array_merge([
            'id' => $maxId,
            'name' => '',
            'kind' => 'service',
            'city' => '',
            'address' => '',
            'phone' => '',
            'website' => '',
            'opening_hours' => '',
            'lat' => null,
            'lon' => null,
            'source' => 'manual',
            'source_ref' => '',
        ], $cand, [
            'id' => $maxId,
            'status' => $status,
            'created_at' => date('Y-m-d H:i:s'),
            'requests' => [],
        ]);
        $rows[] = $row;
        $ids[] = $maxId;
        $added++;
    }
    if ($apply && $added > 0) {
        firmListingsSave($rows);
    }
    return ['added' => $added, 'duplicates' => $dupes, 'ids' => $ids];
}

/**
 * Uvoz jednog grada sa OpenStreetMap-a.
 *
 * @param list<array<string,mixed>>|null $elements test zamena za Overpass odgovor
 * @return array{ok:bool,error?:string,city:string,found:int,relevant:int,added:int,duplicates:int,preview:list<array<string,mixed>>}
 */
function firmImportCity(string $city, bool $apply, ?array $elements = null): array
{
    $report = ['ok' => true, 'city' => $city, 'found' => 0, 'relevant' => 0, 'added' => 0, 'duplicates' => 0, 'preview' => []];
    if ($elements === null) {
        $fetch = firmOverpassFetch($city);
        if (!$fetch['ok']) {
            return array_merge($report, ['ok' => false, 'error' => (string)$fetch['error']]);
        }
        $elements = $fetch['elements'];
    }
    $report['found'] = count($elements);
    $candidates = [];
    foreach ($elements as $el) {
        $row = firmListingFromOsm($el, $city);
        if ($row !== null) {
            $candidates[] = $row;
        }
    }
    $report['relevant'] = count($candidates);
    $report['preview'] = array_slice($candidates, 0, 50);
    $res = firmListingsAddCandidates($candidates, $apply);
    $report['added'] = $res['added'];
    $report['duplicates'] = $res['duplicates'];

    if ($apply) {
        $state = firmImportState();
        $state['done'][$city] = [
            'at' => date('Y-m-d H:i:s'),
            'found' => $report['found'],
            'relevant' => $report['relevant'],
            'added' => $report['added'],
            'duplicates' => $report['duplicates'],
        ];
        writeJsonFile(firmImportStateFilename(), $state);
    }
    return $report;
}

/**
 * CSV uvoz: zaglavlje naziv,grad,tip,adresa,telefon,sajt (tip: servis|prodavnica|oba).
 *
 * @return array{ok:bool,error?:string,rows:int,added:int,duplicates:int,skipped:int}
 */
function firmImportCsv(string $csv, bool $apply): array
{
    $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];
    if (count($lines) < 2) {
        return ['ok' => false, 'error' => 'CSV je prazan.', 'rows' => 0, 'added' => 0, 'duplicates' => 0, 'skipped' => 0];
    }
    $delim = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
    $header = array_map(static fn($h) => mb_strtolower(trim((string)$h)), str_getcsv(array_shift($lines), $delim));
    $map = [
        'name' => ['naziv', 'ime', 'name', 'firma'],
        'city' => ['grad', 'mesto', 'city'],
        'kind' => ['tip', 'vrsta', 'kind', 'type'],
        'address' => ['adresa', 'address'],
        'phone' => ['telefon', 'phone', 'tel'],
        'website' => ['sajt', 'website', 'web', 'url'],
    ];
    $idx = [];
    foreach ($map as $field => $names) {
        foreach ($header as $i => $h) {
            if (in_array($h, $names, true)) {
                $idx[$field] = $i;
                break;
            }
        }
    }
    if (!isset($idx['name'], $idx['city'])) {
        return ['ok' => false, 'error' => 'CSV mora imati kolone „naziv“ i „grad“.', 'rows' => 0, 'added' => 0, 'duplicates' => 0, 'skipped' => 0];
    }
    $candidates = [];
    $skipped = 0;
    foreach ($lines as $line) {
        if (trim($line) === '') {
            continue;
        }
        $cols = str_getcsv($line, $delim);
        $get = static fn(string $f): string => isset($idx[$f]) ? trim((string)($cols[$idx[$f]] ?? '')) : '';
        $name = $get('name');
        $city = $get('city');
        if ($name === '' || $city === '') {
            $skipped++;
            continue;
        }
        $kindRaw = mb_strtolower($get('kind'));
        $kind = match (true) {
            str_contains($kindRaw, 'oba') || str_contains($kindRaw, 'both') => 'both',
            str_contains($kindRaw, 'prod') || str_contains($kindRaw, 'shop') => 'shop',
            default => 'service',
        };
        $website = $get('website');
        if ($website !== '' && preg_match('#^https?://#i', $website) !== 1) {
            $website = 'https://' . $website;
        }
        $candidates[] = [
            'name' => mb_substr($name, 0, 120),
            'kind' => $kind,
            'city' => mb_substr($city, 0, 60),
            'address' => mb_substr($get('address'), 0, 160),
            'phone' => mb_substr($get('phone'), 0, 40),
            'website' => filter_var($website, FILTER_VALIDATE_URL) !== false ? mb_substr($website, 0, 200) : '',
            'source' => 'csv',
        ];
    }
    $res = firmListingsAddCandidates($candidates, $apply);
    return ['ok' => true, 'rows' => count($candidates) + $skipped, 'added' => $res['added'], 'duplicates' => $res['duplicates'], 'skipped' => $skipped];
}

/** @return array<string,mixed>|null */
function firmListingById(int $id): ?array
{
    foreach (firmListingsAll() as $row) {
        if ((int)($row['id'] ?? 0) === $id) {
            return $row;
        }
    }
    return null;
}

/** @param array<string,mixed> $patch */
function firmListingUpdate(int $id, array $patch): bool
{
    $rows = firmListingsAll();
    foreach ($rows as &$row) {
        if ((int)($row['id'] ?? 0) === $id) {
            $row = array_merge($row, $patch, ['id' => $id, 'updated_at' => date('Y-m-d H:i:s')]);
            unset($row);
            firmListingsSave($rows);
            return true;
        }
    }
    unset($row);
    return false;
}

/** @param list<int> $ids */
function firmListingsSetStatus(array $ids, string $status): int
{
    if (!isset(firmListingStatuses()[$status]) && $status !== 'delete') {
        return 0;
    }
    $want = array_flip(array_map('intval', $ids));
    $rows = firmListingsAll();
    $n = 0;
    $out = [];
    foreach ($rows as $row) {
        $id = (int)($row['id'] ?? 0);
        if (isset($want[$id])) {
            $n++;
            if ($status === 'delete') {
                continue;
            }
            $row['status'] = $status;
            $row['updated_at'] = date('Y-m-d H:i:s');
            if ($status === 'approved' && empty($row['approved_at'])) {
                $row['approved_at'] = date('Y-m-d H:i:s');
            }
        }
        $out[] = $row;
    }
    if ($n > 0) {
        firmListingsSave($out);
    }
    return $n;
}

/**
 * Javne (odobrene) firme za grad.
 *
 * @return list<array<string,mixed>>
 */
function firmListingsForCity(string $city, string $kindFilter = ''): array
{
    $slug = citySlug($city);
    $out = [];
    foreach (firmListingsAll() as $row) {
        if (($row['status'] ?? '') !== 'approved' || citySlug((string)($row['city'] ?? '')) !== $slug) {
            continue;
        }
        $kind = (string)($row['kind'] ?? '');
        if ($kindFilter === 'service' && !in_array($kind, ['service', 'both'], true)) {
            continue;
        }
        if ($kindFilter === 'shop' && !in_array($kind, ['shop', 'both'], true)) {
            continue;
        }
        $out[] = $row;
    }
    usort($out, static fn(array $a, array $b): int => strcasecmp((string)$a['name'], (string)$b['name']));
    return $out;
}

/** @return array<string,int> grad → broj odobrenih firmi iz imenika */
function firmListingCityCounts(string $kindFilter = ''): array
{
    $counts = [];
    foreach (firmListingsAll() as $row) {
        if (($row['status'] ?? '') !== 'approved') {
            continue;
        }
        $kind = (string)($row['kind'] ?? '');
        if ($kindFilter === 'service' && !in_array($kind, ['service', 'both'], true)) {
            continue;
        }
        if ($kindFilter === 'shop' && !in_array($kind, ['shop', 'both'], true)) {
            continue;
        }
        $city = trim((string)($row['city'] ?? ''));
        if ($city !== '') {
            $counts[$city] = ($counts[$city] ?? 0) + 1;
        }
    }
    return $counts;
}

/** Grad iz imenika (za /servisi/{grad} kad grad nije u podešavanjima). */
function firmListingFindCity(string $slug): ?string
{
    $slug = citySlug($slug);
    foreach (firmListingsAll() as $row) {
        if (($row['status'] ?? '') === 'approved' && citySlug((string)($row['city'] ?? '')) === $slug) {
            return (string)$row['city'];
        }
    }
    return null;
}

/** Stranica grada ide u Google tek kad ima dovoljno firmi (izbegava „prazne“ stranice). */
function firmDirectoryCityIndexable(int $verified, int $listings): bool
{
    return $verified > 0 || $listings >= 3;
}

/**
 * Zahtev sa javnog sajta: preuzimanje profila ili uklanjanje.
 *
 * @param array<string,mixed> $data
 */
function firmListingAddRequest(int $id, string $type, array $data): bool
{
    if (!in_array($type, ['claim', 'remove'], true)) {
        return false;
    }
    $rows = firmListingsAll();
    foreach ($rows as &$row) {
        if ((int)($row['id'] ?? 0) !== $id) {
            continue;
        }
        $requests = is_array($row['requests'] ?? null) ? $row['requests'] : [];
        $requests[] = array_merge([
            'type' => $type,
            'at' => date('Y-m-d H:i:s'),
            'ip_hash' => substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16),
            'status' => 'open',
        ], array_map(static fn($v) => is_string($v) ? mb_substr(trim($v), 0, 600) : $v, $data));
        $row['requests'] = array_slice($requests, -20);
        if ($type === 'remove' && in_array((string)($row['status'] ?? ''), ['approved', 'pending'], true)) {
            // Lični podaci (preduzetnici): sakrij odmah, admin odlučuje posle.
            $row['status_before_removal'] = $row['status'];
            $row['status'] = 'removal_requested';
        }
        $row['updated_at'] = date('Y-m-d H:i:s');
        unset($row);
        firmListingsSave($rows);
        return true;
    }
    unset($row);
    return false;
}

/** @return list<array{listing:array<string,mixed>,request:array<string,mixed>,index:int}> */
function firmListingOpenRequests(): array
{
    $out = [];
    foreach (firmListingsAll() as $row) {
        foreach ((array)($row['requests'] ?? []) as $i => $req) {
            if (is_array($req) && ($req['status'] ?? '') === 'open') {
                $out[] = ['listing' => $row, 'request' => $req, 'index' => (int)$i];
            }
        }
    }
    usort($out, static fn(array $a, array $b): int => strcmp((string)$b['request']['at'], (string)$a['request']['at']));
    return $out;
}

/**
 * Admin rešava zahtev. claim+approve → zapis „preuzeto“ (sakriven, firma ide kao nalog);
 * remove+approve → zapis obrisan; reject → zahtev zatvoren (remove vraća stari status).
 */
function firmListingResolveRequest(int $id, int $index, bool $approve): bool
{
    $rows = firmListingsAll();
    $out = [];
    $done = false;
    foreach ($rows as $row) {
        if ((int)($row['id'] ?? 0) !== $id || !isset($row['requests'][$index]) || !is_array($row['requests'][$index])) {
            $out[] = $row;
            continue;
        }
        $req = $row['requests'][$index];
        $row['requests'][$index]['status'] = $approve ? 'approved' : 'rejected';
        $row['requests'][$index]['resolved_at'] = date('Y-m-d H:i:s');
        $done = true;
        if (($req['type'] ?? '') === 'remove') {
            if ($approve) {
                continue; // obriši zapis
            }
            if (($row['status'] ?? '') === 'removal_requested') {
                $row['status'] = (string)($row['status_before_removal'] ?? 'approved');
            }
        } elseif (($req['type'] ?? '') === 'claim' && $approve) {
            $row['status'] = 'claimed';
            $row['claimed_user_id'] = (int)($req['user_id'] ?? 0) ?: null;
        }
        $row['updated_at'] = date('Y-m-d H:i:s');
        $out[] = $row;
    }
    if ($done) {
        firmListingsSave($out);
    }
    return $done;
}

/** @return array<string,int> */
function firmListingStatusCounts(): array
{
    $counts = array_fill_keys(array_keys(firmListingStatuses()), 0);
    foreach (firmListingsAll() as $row) {
        $s = (string)($row['status'] ?? '');
        if (isset($counts[$s])) {
            $counts[$s]++;
        }
    }
    return $counts;
}

function firmListingMapUrl(array $row): string
{
    $ref = (string)($row['source_ref'] ?? '');
    if (($row['source'] ?? '') === 'osm' && preg_match('#^(node|way|relation)/\d+$#', $ref) === 1) {
        return 'https://www.openstreetmap.org/' . $ref;
    }
    if (is_numeric($row['lat'] ?? null) && is_numeric($row['lon'] ?? null)) {
        return 'https://www.openstreetmap.org/?mlat=' . $row['lat'] . '&mlon=' . $row['lon'] . '#map=18/' . $row['lat'] . '/' . $row['lon'];
    }
    $q = trim((string)($row['address'] ?? '') . ', ' . (string)($row['city'] ?? ''), ', ');
    return $q !== '' ? 'https://www.openstreetmap.org/search?query=' . rawurlencode($q) : '';
}
