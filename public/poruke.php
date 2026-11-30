<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/bootstrap.php';
requireLogin();

$site = siteSettings();
if (empty($site['enable_messages'])) {
    setFlash('danger', 'Poruke trenutno nisu omogućene.');
    header('Location: /nalog.php');
    exit;
}

$user = currentUser();
$userId = (int)$user['id'];
// Prihvati i ad i ad_id (push/notifikacije ranije su slale ad_id)
$adId = isset($_GET['ad']) ? (int)$_GET['ad'] : (isset($_GET['ad_id']) ? (int)$_GET['ad_id'] : 0);
$withId = isset($_GET['with']) ? (int)$_GET['with'] : 0;
$viewThread = $adId > 0 && $withId > 0;

if (!$viewThread) {
    syncStaleMessageNotifications($userId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('/poruke.php');
    $action = (string)($_POST['action'] ?? 'send');

    if ($action === 'delete_thread') {
        $delAd = (int)($_POST['ad_id'] ?? 0);
        $delWith = (int)($_POST['with_user_id'] ?? 0);
        if ($delAd > 0 && $delWith > 0) {
            $deleted = deleteThread($userId, $delAd, $delWith);
            setFlash('success', 'Konverzacija je obrisana (' . $deleted . ' poruka).');
        } else {
            setFlash('danger', 'Konverzacija nije pronađena.');
        }
        header('Location: /poruke.php');
        exit;
    }

    $replyAd = (int)($_POST['ad_id'] ?? 0);
    $replyTo = (int)($_POST['to_user_id'] ?? 0);
    $body = trim((string)($_POST['message'] ?? ''));

    if ($replyAd <= 0 || $replyTo <= 0 || $body === '') {
        setFlash('danger', 'Poruka nije poslata. Proveri unos.');
        header('Location: /poruke.php');
        exit;
    }

    if ($replyTo === $userId) {
        setFlash('danger', 'Ne možeš slati poruku sebi.');
        header('Location: /poruke.php');
        exit;
    }

    $saved = saveMessage([
        'ad_id' => $replyAd,
        'from_user_id' => $userId,
        'from_name' => (string)$user['full_name'],
        'from_phone' => '',
        'to_user_id' => $replyTo,
        'body' => $body,
    ]);

    if ($saved) {
        setFlash('success', 'Poruka je poslata.');
    } else {
        setFlash('danger', 'Poruka nije poslata.');
    }
    header('Location: /poruke.php?ad=' . $replyAd . '&with=' . $replyTo);
    exit;
}

$pageTitle = 'Poruke — KupiTelefon';
$activePage = 'poruke';
$bodyClass = $viewThread ? 'page-chat' : '';
$hideMobileBar = $viewThread;
$showSearch = false;

$threads = getMessageThreads($userId);
$unreadTotal = getUnreadMessageCount($userId);

$partner = null;
$ad = null;
$threadMessages = [];
$partnerName = '';
$lastMsgId = 0;

if ($viewThread) {
    $partner = findUserById($withId);
    $ad = getAdById($adId);
    if (!$partner || !$ad) {
        setFlash('danger', 'Konverzacija nije pronađena.');
        header('Location: /poruke.php');
        exit;
    }

    markThreadRead($userId, $adId, $withId);
    $threadMessages = getThreadMessages($userId, $adId, $withId);
    $partnerName = (string)(($partner['shop_name'] ?? '') ?: ($partner['full_name'] ?? 'Korisnik'));
    // Osveži niti posle markThreadRead da badge bude tačan
    $threads = getMessageThreads($userId);
    $unreadTotal = getUnreadMessageCount($userId);
}

require __DIR__ . '/partials/layout-start.php';
?>

<div class="main-wrap">
    <main class="content">
        <div class="breadcrumb">
            <a href="/">Početna</a> ›
            <?php if ($viewThread): ?>
                <a href="/poruke.php">Poruke</a> › <?= h($partnerName) ?>
            <?php else: ?>
                Poruke
            <?php endif; ?>
        </div>

        <div class="messages-split<?= $viewThread ? ' has-active-thread' : '' ?>">
            <section class="form-card messages-pane-list" aria-label="Lista razgovora">
                <div class="inbox-head">
                    <?php if (!$viewThread): ?>
                        <h1 style="font-size:20px;margin:0;">Poruke</h1>
                    <?php else: ?>
                        <h2 style="font-size:17px;margin:0;">Poruke</h2>
                    <?php endif; ?>
                    <span class="inbox-unread-label"<?= $unreadTotal <= 0 ? ' hidden' : '' ?>><?= (int)$unreadTotal ?> nepročitanih</span>
                </div>

                <div class="inbox-list" data-live-inbox data-active-ad="<?= $viewThread ? $adId : 0 ?>" data-active-with="<?= $viewThread ? $withId : 0 ?>">
                    <?php if (!$threads): ?>
                        <div class="empty-state visible" data-inbox-empty style="margin:8px 0 0;">
                            <p style="margin-bottom:10px;">Nema poruka. Pošalji poruku direktno sa stranice oglasa.</p>
                            <a class="btn-sm btn-sm-primary" href="/oglasi">Pregledaj oglase</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($threads as $thread): ?>
                            <?php
                            $isCurrentThread = $viewThread && (int)$thread['ad_id'] === $adId && (int)$thread['partner_id'] === $withId;
                            ?>
                            <div class="msg-item-wrap<?= $isCurrentThread ? ' is-current' : '' ?>">
                                <a class="msg-item <?= $thread['unread'] > 0 ? 'unread' : '' ?>" href="/poruke.php?ad=<?= (int)$thread['ad_id'] ?>&with=<?= (int)$thread['partner_id'] ?>" data-thread-key="<?= h((string)$thread['key']) ?>"<?= $isCurrentThread ? ' aria-current="page"' : '' ?>>
                                    <div class="msg-avatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($thread['partner_name'], 0, 1))) ?></div>
                                    <div class="msg-preview">
                                        <strong>
                                            <?= h($thread['partner_name']) ?>
                                            <span data-thread-badge><?php if ($thread['unread'] > 0): ?><?= renderUnreadBadge((int)$thread['unread']) ?><?php endif; ?></span>
                                        </strong>
                                        <span class="msg-ad"><?= h($thread['ad_title']) ?></span>
                                        <span data-thread-preview><?= h($thread['last_body']) ?></span>
                                    </div>
                                    <div class="msg-time" data-thread-time><?= h(formatRelativeTime((string)$thread['last_at'])) ?></div>
                                </a>
                                <form method="POST" action="/poruke.php" class="msg-delete-form" data-confirm-delete="Obrisati konverzaciju?">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_thread">
                                    <input type="hidden" name="ad_id" value="<?= (int)$thread['ad_id'] ?>">
                                    <input type="hidden" name="with_user_id" value="<?= (int)$thread['partner_id'] ?>">
                                    <button type="submit" class="msg-delete-btn" title="Obriši konverzaciju" aria-label="Obriši konverzaciju sa <?= h($thread['partner_name']) ?>">Obriši</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="form-card chat-shell messages-pane-chat" aria-label="Aktivni razgovor">
                <?php if ($viewThread && $ad && $partner): ?>
                    <?php
                    $chatThumb = adPrimaryListingThumb($ad);
                    $chatPrice = adCardPriceMainLabel($ad);
                    $chatSold = !empty($ad['is_sold']);
                    $chatInactive = (int)($ad['is_active'] ?? 1) !== 1;
                    ?>
                    <div class="chat-head">
                        <div class="chat-head-info">
                            <?php if ($chatThumb): ?>
                                <a class="chat-ad-thumb" href="<?= h(adUrl($ad)) ?>" aria-hidden="true" tabindex="-1">
                                    <img src="<?= h($chatThumb) ?>" alt="" width="48" height="48" loading="lazy" decoding="async">
                                </a>
                            <?php endif; ?>
                            <div class="chat-head-copy">
                                <h1 style="font-size:17px;margin:0;"><?= h($partnerName) ?></h1>
                                <a class="chat-ad-link" href="<?= h(adUrl($ad)) ?>"><?= h((string)$ad['title']) ?></a>
                                <div class="chat-ad-meta">
                                    <strong class="chat-ad-price"><?= h($chatPrice) ?></strong>
                                    <?php if ($chatSold): ?>
                                        <span class="chat-ad-status is-sold">Prodato</span>
                                    <?php elseif ($chatInactive): ?>
                                        <span class="chat-ad-status is-off">Neaktivan</span>
                                    <?php else: ?>
                                        <span class="chat-ad-status is-active">Aktivan</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="chat-head-actions">
                            <a class="btn-sm chat-back-btn" href="/poruke.php">← Inbox</a>
                            <form method="POST" action="/poruke.php" data-confirm-delete="Obrisati celu konverzaciju? Ovo se ne može poništiti.">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete_thread">
                                <input type="hidden" name="ad_id" value="<?= $adId ?>">
                                <input type="hidden" name="with_user_id" value="<?= $withId ?>">
                                <button type="submit" class="btn-sm btn-danger-sm">🗑 Obriši</button>
                            </form>
                        </div>
                    </div>

                    <div class="chat-thread" data-chat-thread data-user-id="<?= $userId ?>" aria-live="polite">
                        <?php if (!$threadMessages): ?>
                            <p class="chat-empty" data-chat-empty>Još nema poruka u ovoj konverzaciji. Napiši prvu.</p>
                        <?php endif; ?>
                        <?php
                        $prevDate = '';
                        foreach ($threadMessages as $msg):
                            $mine = (int)($msg['from_user_id'] ?? 0) === $userId;
                            $lastMsgId = max($lastMsgId, (int)($msg['id'] ?? 0));
                            $msgDate = substr((string)($msg['created_at'] ?? ''), 0, 10);
                            if ($msgDate !== '' && $msgDate !== $prevDate):
                                $prevDate = $msgDate;
                                $today = date('Y-m-d');
                                $yesterday = date('Y-m-d', strtotime('-1 day'));
                                $dateLabel = $msgDate === $today ? 'Danas' : ($msgDate === $yesterday ? 'Juče' : date('d.m.Y.', strtotime($msgDate)));
                                ?>
                                <div class="chat-date-sep"><span><?= h($dateLabel) ?></span></div>
                            <?php endif; ?>
                            <div class="chat-bubble <?= $mine ? 'mine' : 'theirs' ?>" data-msg-id="<?= (int)$msg['id'] ?>">
                                <div class="chat-bubble-body"><?= nl2br(h((string)$msg['body'])) ?></div>
                                <div class="chat-bubble-meta"><?= h(formatRelativeTime((string)$msg['created_at'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form method="POST" class="chat-compose" data-live-chat data-ad-id="<?= $adId ?>" data-with-id="<?= $withId ?>" data-last-id="<?= $lastMsgId ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="ad_id" value="<?= $adId ?>">
                        <input type="hidden" name="to_user_id" value="<?= $withId ?>">
                        <textarea name="message" rows="1" placeholder="Napiši poruku…" required data-chat-input enterkeyhint="send" aria-label="Poruka"></textarea>
                        <button class="chat-send-btn" type="submit" data-chat-send aria-label="Pošalji" title="Pošalji (Enter)">
                            <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">
                                <path fill="currentColor" d="M3.4 20.6 21 12 3.4 3.4l-.1 6.8L15 12 3.3 13.8l.1 6.8Z"/>
                            </svg>
                        </button>
                    </form>
                    <div class="chat-live-hint" data-chat-status role="status" aria-live="polite">Uživo · nove poruke stižu automatski</div>
                <?php else: ?>
                    <div class="chat-placeholder">
                        <strong>Izaberi razgovor sa leve strane</strong>
                        <p>Ovde će se prikazati poruke, fotografija i cena oglasa.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<?php require __DIR__ . '/partials/layout-end.php'; ?>
