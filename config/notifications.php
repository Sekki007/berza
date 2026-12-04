<?php

declare(strict_types=1);

function ensureNotificationsFile(): void
{
    if (function_exists('usesMySqlStorage') && usesMySqlStorage()) {
        return;
    }
    if (!file_exists(dataPath('notifications.json'))) {
        writeJsonFile('notifications.json', []);
    }
}

function getAllNotifications(): array
{
    ensureNotificationsFile();
    $items = readJsonFile('notifications.json');
    usort($items, static fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
    return $items;
}

function getNotificationsForUser(int $userId, bool $unreadOnly = false): array
{
    return array_values(array_filter(getAllNotifications(), static function ($n) use ($userId, $unreadOnly) {
        if ((int)($n['user_id'] ?? 0) !== $userId) {
            return false;
        }
        if ($unreadOnly && !empty($n['is_read'])) {
            return false;
        }
        return true;
    }));
}

function getUnreadNotificationCount(int $userId): int
{
    return count(getNotificationsForUser($userId, true));
}

function createNotification(int $userId, string $type, string $title, string $body, string $link = ''): int
{
    if ($userId <= 0) {
        return 0;
    }
    ensureNotificationsFile();
    $items = readJsonFile('notifications.json');
    $maxId = 0;
    foreach ($items as $item) {
        $maxId = max($maxId, (int)($item['id'] ?? 0));
    }
    $id = $maxId + 1;
    $items[] = [
        'id' => $id,
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'body' => $body,
        'link' => $link,
        'is_read' => false,
        'created_at' => date('Y-m-d H:i:s'),
    ];
    writeJsonFile('notifications.json', $items);
    return $id;
}

function markNotificationRead(int $notificationId, int $userId): bool
{
    $items = readJsonFile('notifications.json');
    $changed = false;
    foreach ($items as &$item) {
        if ((int)($item['id'] ?? 0) === $notificationId && (int)($item['user_id'] ?? 0) === $userId) {
            $item['is_read'] = true;
            $changed = true;
            break;
        }
    }
    unset($item);
    if ($changed) {
        writeJsonFile('notifications.json', $items);
    }
    return $changed;
}

function deleteNotification(int $notificationId, int $userId): bool
{
    $items = readJsonFile('notifications.json');
    $filtered = array_values(array_filter($items, static fn($item) =>
        !((int)($item['id'] ?? 0) === $notificationId && (int)($item['user_id'] ?? 0) === $userId)
    ));
    if (count($filtered) === count($items)) {
        return false;
    }
    writeJsonFile('notifications.json', $filtered);
    return true;
}

function deleteAllNotificationsForUser(int $userId): int
{
    $items = readJsonFile('notifications.json');
    $filtered = array_values(array_filter($items, static fn($item) => (int)($item['user_id'] ?? 0) !== $userId));
    $deleted = count($items) - count($filtered);
    if ($deleted > 0) {
        writeJsonFile('notifications.json', $filtered);
    }
    return $deleted;
}

function markAllNotificationsRead(int $userId): void
{
    $items = readJsonFile('notifications.json');
    $changed = false;
    foreach ($items as &$item) {
        if ((int)($item['user_id'] ?? 0) === $userId && empty($item['is_read'])) {
            $item['is_read'] = true;
            $changed = true;
        }
    }
    unset($item);
    if ($changed) {
        writeJsonFile('notifications.json', $items);
    }
}

/**
 * Kad se otvori chat, označi i in-app „Nova poruka” obaveštenja za taj thread.
 */
function markMessageNotificationsRead(int $userId, int $adId, int $partnerId): int
{
    if ($userId <= 0 || $adId <= 0 || $partnerId <= 0) {
        return 0;
    }
    ensureNotificationsFile();
    $items = readJsonFile('notifications.json');
    $changed = 0;
    foreach ($items as &$item) {
        if ((int)($item['user_id'] ?? 0) !== $userId) {
            continue;
        }
        if (!empty($item['is_read'])) {
            continue;
        }
        if ((string)($item['type'] ?? '') !== 'new_message') {
            continue;
        }
        $parsed = parseMessageNotificationLink((string)($item['link'] ?? ''));
        if ($parsed === null) {
            continue;
        }
        if ($parsed['ad_id'] === $adId && $parsed['with'] === $partnerId) {
            $item['is_read'] = true;
            $changed++;
        }
    }
    unset($item);
    if ($changed > 0) {
        writeJsonFile('notifications.json', $items);
    }
    return $changed;
}

/** @return array{ad_id:int,with:int}|null */
function parseMessageNotificationLink(string $link): ?array
{
    $link = trim($link);
    if ($link === '') {
        return null;
    }
    $query = parse_url($link, PHP_URL_QUERY);
    if (!is_string($query) || $query === '') {
        return null;
    }
    $params = [];
    parse_str($query, $params);
    $adId = (int)($params['ad'] ?? $params['ad_id'] ?? 0);
    $with = (int)($params['with'] ?? 0);
    if ($adId <= 0 || $with <= 0) {
        return null;
    }
    return ['ad_id' => $adId, 'with' => $with];
}

/**
 * Obaveštenja „Nova poruka” čiji je chat već pročitan — označi pročitanim.
 */
function syncStaleMessageNotifications(int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }
    ensureNotificationsFile();
    $items = readJsonFile('notifications.json');
    $hasUnreadMessageNotifs = false;
    foreach ($items as $item) {
        if ((int)($item['user_id'] ?? 0) === $userId
            && empty($item['is_read'])
            && (string)($item['type'] ?? '') === 'new_message'
        ) {
            $hasUnreadMessageNotifs = true;
            break;
        }
    }
    if (!$hasUnreadMessageNotifs) {
        return 0;
    }

    $unreadKeys = [];
    foreach (readJsonFile('messages.json') as $msg) {
        if ((int)($msg['to_user_id'] ?? 0) !== $userId) {
            continue;
        }
        if (!empty($msg['is_read'])) {
            continue;
        }
        $adId = (int)($msg['ad_id'] ?? 0);
        $from = (int)($msg['from_user_id'] ?? 0);
        if ($adId > 0 && $from > 0) {
            $unreadKeys[$adId . ':' . $from] = true;
        }
    }

    $changed = 0;
    foreach ($items as &$item) {
        if ((int)($item['user_id'] ?? 0) !== $userId) {
            continue;
        }
        if (!empty($item['is_read'])) {
            continue;
        }
        if ((string)($item['type'] ?? '') !== 'new_message') {
            continue;
        }
        $parsed = parseMessageNotificationLink((string)($item['link'] ?? ''));
        if ($parsed === null) {
            continue;
        }
        $key = $parsed['ad_id'] . ':' . $parsed['with'];
        if (!isset($unreadKeys[$key])) {
            $item['is_read'] = true;
            $changed++;
        }
    }
    unset($item);
    if ($changed > 0) {
        writeJsonFile('notifications.json', $items);
    }
    return $changed;
}

function sendRawEmail(string $toEmail, string $subject, string $body, ?string $toName = null): bool
{
    require_once __DIR__ . '/mail.php';

    $toEmail = trim($toEmail);
    if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    // Prefer Zoho SMTP; fallback to PHP mail() only if SMTP disabled/missing.
    if (mailIsConfigured()) {
        $result = sendSmtpEmail($toEmail, $subject, $body, $toName);
        return !empty($result['ok']);
    }

    $settings = siteSettings();
    $from = trim((string)($settings['contact_email'] ?? ''));
    $smtpFrom = trim((string)envValue('SMTP_FROM_EMAIL', 'podrska@kupitelefon.rs'));
    if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $from = filter_var($smtpFrom, FILTER_VALIDATE_EMAIL) ? $smtpFrom : 'podrska@kupitelefon.rs';
    }
    $fromName = trim((string)envValue('SMTP_FROM_NAME', 'KupiTelefon.rs'));
    $headers = 'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $from . ">\r\n"
        . 'Reply-To: ' . $from . "\r\n"
        . 'Content-Type: text/plain; charset=UTF-8';
    $ok = @mail($toEmail, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    if (function_exists('mailLog')) {
        mailLog((bool)$ok, $toEmail, $subject, $ok ? null : 'PHP mail() failed or SMTP not configured');
    }
    return (bool)$ok;
}

function userWantsEmailNotifications(?array $user): bool
{
    if (!$user) {
        return false;
    }
    if (array_key_exists('notify_email', $user)) {
        return !empty($user['notify_email']);
    }
    return true;
}

function emailNotificationsEnabled(): bool
{
    $settings = siteSettings();
    if (array_key_exists('enable_email_notifications', $settings)) {
        return !empty($settings['enable_email_notifications']);
    }
    return !empty($settings['enable_expiry_email']);
}

/**
 * In-app always; email when global + user preference + valid email.
 */
function notifyUser(int $userId, string $type, string $title, string $body, string $link = '', bool $emailToo = true): int
{
    $id = createNotification($userId, $type, $title, $body, $link);
    if (function_exists('telegramEnabled') && telegramEnabled()) {
        sendUserTelegramNotification($userId, $type, $title, $body, $link);
    }
    if (function_exists('sendPushToUser')) {
        // Push: nove poruke + ostala obaveštenja ako je uključen kanal
        $pushBody = trim(preg_replace('/\s+/u', ' ', str_replace(["\r", "\n"], ' ', $body)) ?? $body);
        if (mb_strlen($pushBody) > 160) {
            $pushBody = mb_substr($pushBody, 0, 157) . '…';
        }
        sendPushToUser($userId, $type, $title, $pushBody, $link);
    }
    if ($emailToo && emailNotificationsEnabled()) {
        $user = findUserById($userId);
        if ($user && userWantsEmailNotifications($user)) {
            $name = trim((string)($user['full_name'] ?? $user['username'] ?? ''));
            $templateKey = in_array($type, ['new_message', 'ad_expiry_warning', 'ad_expired', 'saved_search_match'], true)
                ? $type
                : 'notification';
            $rendered = renderEmailTemplate($templateKey, [
                'name' => $name,
                'title' => $title,
                'body' => $body,
                'link' => $link,
            ]);
            sendUserEmail(
                $userId,
                $rendered['subject'] !== '' ? $rendered['subject'] : ('KupiTelefon: ' . $title),
                $rendered['body'] !== '' ? $rendered['body'] : $body,
                $name !== '' ? $name : null
            );
        }
    }
    return $id;
}

function sendUserEmail(int $userId, string $subject, string $body, ?string $toName = null): bool
{
    if (!emailNotificationsEnabled()) {
        return false;
    }
    $user = findUserById($userId);
    if (!$user || !userWantsEmailNotifications($user)) {
        return false;
    }
    $email = trim((string)($user['email'] ?? ''));
    $name = $toName;
    if ($name === null) {
        $name = trim((string)($user['full_name'] ?? $user['username'] ?? '')) ?: null;
    }
    return sendRawEmail($email, $subject, $body, $name);
}

function adMaxActiveDays(): int
{
    return max(1, (int)(siteSettings()['ad_max_active_days'] ?? 30));
}

function adExpiryWarningDays(): int
{
    return max(1, (int)(siteSettings()['ad_expiry_warning_days'] ?? 3));
}

function adExpiryEnabled(): bool
{
    return !empty(siteSettings()['enable_ad_expiry']);
}

function computeAdExpiresAt(?string $fromDate = null): string
{
    return computeAdExpiresAtDays(adMaxActiveDays(), $fromDate);
}

/** Istek oglasa za tačno N dana od $fromDate (podrazumevano sada). */
function computeAdExpiresAtDays(int $days, ?string $fromDate = null): string
{
    $days = max(1, min(365, $days));
    $base = $fromDate ? strtotime($fromDate) : time();
    if ($base === false) {
        $base = time();
    }
    return date('Y-m-d H:i:s', $base + $days * 86400);
}

function adDaysRemaining(array $ad): ?int
{
    if (empty($ad['expires_at'])) {
        return null;
    }
    $ts = strtotime((string)$ad['expires_at']);
    if ($ts === false) {
        return null;
    }
    return (int)ceil(($ts - time()) / 86400);
}

function renewAd(int $adId, int $userId): bool
{
    $ad = getAdById($adId);
    if (!$ad || (int)($ad['created_by'] ?? 0) !== $userId) {
        return false;
    }
    $ads = readJsonFile('ads.json');
    foreach ($ads as &$row) {
        if ((int)($row['id'] ?? 0) !== $adId) {
            continue;
        }
        $row['is_active'] = 1;
        $row['is_sold'] = (int)($row['is_sold'] ?? 0);
        $row['expires_at'] = computeAdExpiresAt();
        $row['expiry_warned_at'] = null;
        $row['updated_at'] = date('Y-m-d H:i:s');
        writeJsonFile('ads.json', $ads);
        return true;
    }
    return false;
}

/**
 * Admin obnova: produži rok za N dana (bez kredita), opciono bump na vrh liste.
 */
function adminRenewAd(int $adId, int $days = 30, bool $bumpToTop = true): bool
{
    if ($adId <= 0) {
        return false;
    }
    $days = max(1, min(365, $days));
    $ads = readJsonFile('ads.json');
    foreach ($ads as &$row) {
        if ((int)($row['id'] ?? 0) !== $adId) {
            continue;
        }
        $now = date('Y-m-d H:i:s');
        $row['is_active'] = 1;
        $row['is_sold'] = (int)($row['is_sold'] ?? 0);
        $row['expires_at'] = computeAdExpiresAtDays($days);
        $row['expiry_warned_at'] = null;
        $row['updated_at'] = $now;
        if ($bumpToTop) {
            $row['bumped_at'] = $now;
        }
        writeJsonFile('ads.json', $ads);
        return true;
    }
    return false;
}

/**
 * Oglasi koji uskoro ističu (ili su već istekli).
 *
 * @return list<array<string,mixed>>
 */
function getAdsExpiringSoon(int $withinDays = 7, bool $includeExpired = true): array
{
    $withinDays = max(0, min(90, $withinDays));
    $now = time();
    $horizon = $now + ($withinDays * 86400);
    $out = [];

    foreach (readJsonFile('ads.json') as $ad) {
        if (!is_array($ad)) {
            continue;
        }
        if (!empty($ad['is_sold'])) {
            continue;
        }

        $expiresRaw = (string)($ad['expires_at'] ?? '');
        if ($expiresRaw === '') {
            if ((int)($ad['is_active'] ?? 0) !== 1) {
                continue;
            }
            // Aktivni bez datuma — tretiraj kao da treba da dobije rok
            $ad['_days_left'] = null;
            $ad['_expiry_status'] = 'no_date';
            $out[] = $ad;
            continue;
        }

        $expiresTs = strtotime($expiresRaw);
        if ($expiresTs === false) {
            continue;
        }

        $daysLeft = (int)ceil(($expiresTs - $now) / 86400);
        $isActive = (int)($ad['is_active'] ?? 0) === 1;

        if ($expiresTs <= $now) {
            if (!$includeExpired) {
                continue;
            }
            // Samo relativno skoro istekli (do 30 dana unazad) da lista ne bude beskrajna
            if (($now - $expiresTs) > 30 * 86400) {
                continue;
            }
            $ad['_days_left'] = $daysLeft;
            $ad['_expiry_status'] = 'expired';
            $out[] = $ad;
            continue;
        }

        if (!$isActive) {
            continue;
        }

        if ($expiresTs > $horizon) {
            continue;
        }

        $ad['_days_left'] = $daysLeft;
        $ad['_expiry_status'] = $daysLeft <= 3 ? 'urgent' : 'soon';
        $out[] = $ad;
    }

    usort($out, static function (array $a, array $b): int {
        $ae = strtotime((string)($a['expires_at'] ?? '')) ?: PHP_INT_MAX;
        $be = strtotime((string)($b['expires_at'] ?? '')) ?: PHP_INT_MAX;
        if ($ae === $be) {
            return ((int)($a['id'] ?? 0)) <=> ((int)($b['id'] ?? 0));
        }
        return $ae <=> $be;
    });

    return $out;
}

function getAdsExpiringSoonCount(int $withinDays = 7): int
{
    return count(getAdsExpiringSoon($withinDays, true));
}

/**
 * Deaktivira istekle oglase i šalje upozorenja N dana ranije.
 * Radi max jednom na 30 min (throttle).
 */
function processAdExpirations(bool $force = false): array
{
    $result = ['warned' => 0, 'expired' => 0, 'skipped' => false];
    if (!adExpiryEnabled()) {
        $result['skipped'] = true;
        return $result;
    }

    $statePath = 'expiry_state.json';
    $state = readJsonFile($statePath);
    $lastRun = strtotime((string)($state['last_run'] ?? '')) ?: 0;
    if (!$force && $lastRun > 0 && (time() - $lastRun) < 1800) {
        $result['skipped'] = true;
        return $result;
    }

    $warningDays = adExpiryWarningDays();
    $ads = readJsonFile('ads.json');
    $changed = false;
    $now = time();

    foreach ($ads as &$ad) {
        if ((int)($ad['is_active'] ?? 0) !== 1) {
            continue;
        }
        if (!empty($ad['is_sold'])) {
            continue;
        }

        if (empty($ad['expires_at'])) {
            $created = (string)($ad['created_at'] ?? date('Y-m-d H:i:s'));
            $ad['expires_at'] = computeAdExpiresAt($created);
            $changed = true;
        }

        $expiresTs = strtotime((string)$ad['expires_at']);
        if ($expiresTs === false) {
            continue;
        }

        $ownerId = (int)($ad['created_by'] ?? 0);
        $title = (string)($ad['title'] ?? 'Oglas');
        $adId = (int)($ad['id'] ?? 0);
        $daysLeft = (int)ceil(($expiresTs - $now) / 86400);

        // Upozorenje pre isteka
        if ($daysLeft > 0 && $daysLeft <= $warningDays && empty($ad['expiry_warned_at']) && $ownerId > 0) {
            $ad['expiry_warned_at'] = date('Y-m-d H:i:s');
            $changed = true;
            $result['warned']++;
            notifyUser(
                $ownerId,
                'ad_expiry_warning',
                'Oglas uskoro ističe',
                "Oglas „{$title}” ističe za {$daysLeft} dana ({$ad['expires_at']}). Produži ga na nalogu da ostane aktivan.",
                '/nalog.php?tab=oglasi'
            );
        }

        // Istekao
        if ($expiresTs <= $now) {
            $ad['is_active'] = 0;
            $ad['updated_at'] = date('Y-m-d H:i:s');
            $changed = true;
            $result['expired']++;
            if ($ownerId > 0) {
                notifyUser(
                    $ownerId,
                    'ad_expired',
                    'Oglas je istekao',
                    "Oglas „{$title}” više nije aktivan. Možeš ga produžiti na nalogu.",
                    '/nalog.php?tab=oglasi'
                );
            }
        }
    }
    unset($ad);

    if ($changed) {
        writeJsonFile('ads.json', $ads);
    }
    writeJsonFile($statePath, ['last_run' => date('Y-m-d H:i:s'), 'last_result' => $result]);

    return $result;
}

function getAllNotificationPrefsMap(): array
{
    $file = dataPath('notification_prefs.json');
    if (!is_file($file)) {
        return [];
    }
    $raw = json_decode((string)@file_get_contents($file), true);
    return is_array($raw) ? $raw : [];
}

function getUserNotificationPrefs(int $userId): array
{
    $defaults = [
        'new_ad_alerts_enabled' => false,
        'price_drop_alerts_enabled' => true,
        'alert_brands' => [],
        'alert_city' => '',
    ];
    if ($userId <= 0) {
        return $defaults;
    }
    $all = getAllNotificationPrefsMap();
    $row = $all[(string)$userId] ?? null;
    if (!is_array($row)) {
        return $defaults;
    }
    $brands = array_values(array_filter(array_map(static fn($b) => trim((string)$b), (array)($row['alert_brands'] ?? []))));
    return [
        'new_ad_alerts_enabled' => !empty($row['new_ad_alerts_enabled']),
        'price_drop_alerts_enabled' => !array_key_exists('price_drop_alerts_enabled', $row) || !empty($row['price_drop_alerts_enabled']),
        'alert_brands' => $brands,
        'alert_city' => trim((string)($row['alert_city'] ?? '')),
    ];
}

function saveUserNotificationPrefs(int $userId, array $prefs): array
{
    $clean = [
        'new_ad_alerts_enabled' => !empty($prefs['new_ad_alerts_enabled']),
        'price_drop_alerts_enabled' => !array_key_exists('price_drop_alerts_enabled', $prefs) || !empty($prefs['price_drop_alerts_enabled']),
        'alert_brands' => array_values(array_unique(array_filter(array_map(static fn($b) => trim((string)$b), (array)($prefs['alert_brands'] ?? []))))),
        'alert_city' => mb_substr(trim((string)($prefs['alert_city'] ?? '')), 0, 60),
        'updated_at' => date('Y-m-d H:i:s'),
    ];
    if ($userId <= 0) {
        return $clean;
    }
    $file = dataPath('notification_prefs.json');
    $fp = @fopen($file, 'c+');
    if ($fp !== false) {
        if (@flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $all = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
            if (!is_array($all)) {
                $all = [];
            }
            $all[(string)$userId] = $clean;
            $json = json_encode($all, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            if (is_string($json)) {
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, $json);
                fflush($fp);
            }
            @flock($fp, LOCK_UN);
        }
        fclose($fp);
    }
    return $clean;
}

function trackUserFavoriteForPriceDrop(int $userId, int $adId, bool $favorited): void
{
    if ($userId <= 0 || $adId <= 0) {
        return;
    }
    $file = dataPath('user_favorites_map.json');
    $fp = @fopen($file, 'c+');
    if ($fp === false) {
        return;
    }
    if (@flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $map = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($map)) {
            $map = [];
        }
        $key = (string)$adId;
        $users = array_values(array_unique(array_map('intval', (array)($map[$key] ?? []))));
        if ($favorited) {
            if (!in_array($userId, $users, true)) {
                $users[] = $userId;
            }
            $map[$key] = $users;
        } else {
            $users = array_values(array_filter($users, static fn(int $u): bool => $u !== $userId));
            if ($users === []) {
                unset($map[$key]);
            } else {
                $map[$key] = $users;
            }
        }
        $json = json_encode($map, JSON_UNESCAPED_UNICODE);
        if (is_string($json)) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, $json);
            fflush($fp);
        }
        @flock($fp, LOCK_UN);
    }
    fclose($fp);
}

function notifySubscribersNewAd(array $ad): void
{
    $adId = (int)($ad['id'] ?? 0);
    if ($adId <= 0 || (int)($ad['is_active'] ?? 0) !== 1) {
        return;
    }
    $allPrefs = getAllNotificationPrefsMap();
    if ($allPrefs === []) {
        return;
    }
    $ownerId = (int)($ad['created_by'] ?? 0);
    $brand = mb_strtolower(trim((string)($ad['brand'] ?? '')));
    $city = mb_strtolower(trim((string)($ad['location'] ?? '')));
    $title = trim((string)($ad['title'] ?? 'Novi oglas'));
    $priceLabel = function_exists('formatAdPrice') ? formatAdPrice($ad) : '';
    $link = function_exists('adUrl') ? adUrl($ad) : ('/oglas/' . $adId);
    $body = $title . ($priceLabel !== '' ? ' · ' . $priceLabel : '') . ($city !== '' ? ' (' . trim((string)$ad['location']) . ')' : '');

    foreach ($allPrefs as $uidStr => $row) {
        if (!is_array($row) || empty($row['new_ad_alerts_enabled'])) {
            continue;
        }
        $uid = (int)$uidStr;
        if ($uid <= 0 || $uid === $ownerId) {
            continue;
        }
        $brandsFilter = array_values(array_filter(array_map(static fn($b) => mb_strtolower(trim((string)$b)), (array)($row['alert_brands'] ?? []))));
        if ($brandsFilter !== [] && ($brand === '' || !in_array($brand, $brandsFilter, true))) {
            continue;
        }
        $cityFilter = mb_strtolower(trim((string)($row['alert_city'] ?? '')));
        if ($cityFilter !== '' && ($city === '' || !str_contains($city, $cityFilter))) {
            continue;
        }
        if (function_exists('notifyUser')) {
            notifyUser($uid, 'new_ad', 'Novi oglas na KupiTelefon', $body, $link);
        } else {
            createNotification($uid, 'new_ad', 'Novi oglas na KupiTelefon', $body, $link);
        }
    }
}

function notifyFavoritePriceDrop(array $ad, int $oldPrice, int $newPrice): void
{
    $adId = (int)($ad['id'] ?? 0);
    if ($adId <= 0 || $oldPrice <= 0 || $newPrice <= 0 || $newPrice >= $oldPrice) {
        return;
    }
    $file = dataPath('user_favorites_map.json');
    if (!is_file($file)) {
        return;
    }
    $map = json_decode((string)@file_get_contents($file), true);
    $users = is_array($map[(string)$adId] ?? null) ? $map[(string)$adId] : [];
    if ($users === []) {
        return;
    }

    $ownerId = (int)($ad['created_by'] ?? 0);
    $cur = strtolower(trim((string)($ad['currency'] ?? 'eur'))) === 'rsd' ? 'din' : '€';
    $diff = $oldPrice - $newPrice;
    $title = trim((string)($ad['title'] ?? 'Omiljeni oglas'));
    $link = function_exists('adUrl') ? adUrl($ad) : ('/oglas/' . $adId);
    $body = "{$title} — cena spuštena za {$diff} {$cur} (sada {$newPrice} {$cur})";

    foreach ($users as $uidRaw) {
        $uid = (int)$uidRaw;
        if ($uid <= 0 || $uid === $ownerId) {
            continue;
        }
        $prefs = getUserNotificationPrefs($uid);
        if (empty($prefs['price_drop_alerts_enabled'])) {
            continue;
        }
        if (function_exists('notifyUser')) {
            notifyUser($uid, 'price_drop', 'Cena je spuštena!', $body, $link);
        } else {
            createNotification($uid, 'price_drop', 'Cena je spuštena!', $body, $link);
        }
    }
}

