<?php

declare(strict_types=1);

function supportChatsFilePath(): string
{
    return dataPath('support_chats.json');
}

function readSupportChats(): array
{
    $data = readJsonFile('support_chats.json');
    return is_array($data) ? $data : [];
}

function saveSupportChats(array $threads): void
{
    writeJsonFile('support_chats.json', array_values($threads));
}

function getSupportThreads(): array
{
    $threads = readSupportChats();
    usort($threads, static function ($a, $b) {
        $ua = (int)($a['unread_for_admin'] ?? 0) > 0 ? 1 : 0;
        $ub = (int)($b['unread_for_admin'] ?? 0) > 0 ? 1 : 0;
        if ($ua !== $ub) {
            return $ub <=> $ua;
        }
        return strcmp((string)($b['updated_at'] ?? ''), (string)($a['updated_at'] ?? ''));
    });
    return $threads;
}

function getUnreadSupportThreadsCount(): int
{
    $count = 0;
    foreach (readSupportChats() as $t) {
        if ((int)($t['unread_for_admin'] ?? 0) > 0) {
            $count++;
        }
    }
    return $count;
}

function getSupportThreadForUser(int $userId): array
{
    foreach (readSupportChats() as $t) {
        if ((int)($t['user_id'] ?? 0) === $userId) {
            return $t;
        }
    }
    $u = findUserById($userId) ?? [];
    return [
        'user_id' => $userId,
        'user_name' => (string)($u['full_name'] ?: $u['username'] ?? ('Korisnik #' . $userId)),
        'user_email' => (string)($u['email'] ?? ''),
        'user_phone' => (string)($u['phone'] ?? ''),
        'topic' => 'Opšta podrška',
        'status' => 'open',
        'unread_for_admin' => 0,
        'unread_for_user' => 0,
        'updated_at' => '',
        'messages' => [],
    ];
}

function markSupportThreadRead(int $userId, string $viewer = 'user'): void
{
    if ($userId <= 0) {
        return;
    }
    $threads = readSupportChats();
    $changed = false;
    foreach ($threads as &$t) {
        if ((int)($t['user_id'] ?? 0) === $userId) {
            if ($viewer === 'admin' && (int)($t['unread_for_admin'] ?? 0) > 0) {
                $t['unread_for_admin'] = 0;
                $changed = true;
            } elseif ($viewer === 'user' && (int)($t['unread_for_user'] ?? 0) > 0) {
                $t['unread_for_user'] = 0;
                $changed = true;
            }
            break;
        }
    }
    unset($t);
    if ($changed) {
        saveSupportChats($threads);
    }
}

function setSupportThreadStatus(int $userId, string $status): bool
{
    $status = $status === 'closed' ? 'closed' : 'open';
    $threads = readSupportChats();
    foreach ($threads as &$t) {
        if ((int)($t['user_id'] ?? 0) === $userId) {
            $t['status'] = $status;
            saveSupportChats($threads);
            return true;
        }
    }
    return false;
}

function appendSupportMessage(int $userId, string $sender, string $text, string $topic = ''): array
{
    $text = trim($text);
    $topic = trim($topic);
    $sender = $sender === 'admin' ? 'admin' : 'user';
    $now = date('Y-m-d H:i:s');
    $threads = readSupportChats();
    $foundIdx = -1;
    foreach ($threads as $idx => $t) {
        if ((int)($t['user_id'] ?? 0) === $userId) {
            $foundIdx = $idx;
            break;
        }
    }

    $u = findUserById($userId) ?? [];
    $userName = trim((string)($u['full_name'] ?: $u['username'] ?? ('Korisnik #' . $userId)));
    if ($foundIdx < 0) {
        $threads[] = [
            'user_id' => $userId,
            'user_name' => $userName,
            'user_email' => (string)($u['email'] ?? ''),
            'user_phone' => (string)($u['phone'] ?? ''),
            'topic' => $topic !== '' ? $topic : 'Opšta podrška',
            'status' => 'open',
            'unread_for_admin' => 0,
            'unread_for_user' => 0,
            'updated_at' => $now,
            'messages' => [],
        ];
        $foundIdx = count($threads) - 1;
    }

    $thread = $threads[$foundIdx];
    $thread['user_name'] = $userName;
    $thread['user_email'] = (string)($u['email'] ?? $thread['user_email'] ?? '');
    $thread['user_phone'] = (string)($u['phone'] ?? $thread['user_phone'] ?? '');
    if ($topic !== '' && $sender === 'user') {
        $thread['topic'] = $topic;
    }
    $thread['status'] = 'open';
    $thread['updated_at'] = $now;

    $msgs = is_array($thread['messages'] ?? null) ? $thread['messages'] : [];
    $maxId = 0;
    foreach ($msgs as $m) {
        $maxId = max($maxId, (int)($m['id'] ?? 0));
    }
    $msgs[] = [
        'id' => $maxId + 1,
        'sender' => $sender,
        'text' => $text,
        'created_at' => $now,
    ];
    $thread['messages'] = $msgs;

    if ($sender === 'user') {
        $thread['unread_for_admin'] = (int)($thread['unread_for_admin'] ?? 0) + 1;
        $thread['unread_for_user'] = 0;
    } else {
        $thread['unread_for_user'] = (int)($thread['unread_for_user'] ?? 0) + 1;
        $thread['unread_for_admin'] = 0;
    }

    $threads[$foundIdx] = $thread;
    saveSupportChats($threads);

    $preview = mb_strlen($text, 'UTF-8') > 120 ? mb_substr($text, 0, 117, 'UTF-8') . '…' : $text;

    if ($sender === 'user') {
        // Obavesti admine u aplikaciji / na sajtu
        if (function_exists('getUsers') && function_exists('createNotification')) {
            foreach (getUsers() as $admin) {
                if (($admin['role'] ?? '') === 'admin') {
                    $aid = (int)($admin['id'] ?? 0);
                    if ($aid > 0) {
                        createNotification(
                            $aid,
                            'support_user',
                            'Nova poruka podrške: ' . $userName,
                            $preview,
                            '/admin_support.php?user_id=' . $userId
                        );
                        if (function_exists('sendPushToUser')) {
                            @sendPushToUser($aid, 'support_user', 'Podrška: ' . $userName, $preview, '/admin_support.php?user_id=' . $userId);
                        }
                    }
                }
            }
        }
        // Opcionalno Telegram obaveštenje adminu ako je podešen TELEGRAM_ADMIN_CHAT_ID
        if (function_exists('telegramEnabled') && telegramEnabled() && function_exists('telegramApiRequest')) {
            $adminChatId = trim((string)(function_exists('envValue') ? envValue('TELEGRAM_ADMIN_CHAT_ID', '') : ''));
            if ($adminChatId !== '') {
                @telegramApiRequest('sendMessage', [
                    'chat_id' => $adminChatId,
                    'text' => "💬 Nova podrška ({$userName}, #{$userId})\nTema: {$thread['topic']}\n\n{$preview}\n\nOdgovori: https://kupitelefon.rs/admin_support.php?user_id={$userId}",
                ]);
            }
        }
    } else {
        // Admin odgovorio korisniku -> in-app notifikacija + push
        if (function_exists('createNotification')) {
            createNotification(
                $userId,
                'support_reply',
                'Odgovor KupiTelefon podrške',
                $preview,
                '/podrska'
            );
        }
        if (function_exists('sendPushToUser')) {
            @sendPushToUser($userId, 'support_reply', 'KupiTelefon Podrška', $preview, '/podrska');
        }
    }

    return $thread;
}
