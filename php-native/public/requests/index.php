<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireRole('seeker');

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Format a database datetime as a Persian (Jalali) date and 24-hour time. */
function request_jalali_datetime(string $value): string
{
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }

    $gy = (int) date('Y', $timestamp);
    $gm = (int) date('n', $timestamp);
    $gd = (int) date('j', $timestamp);
    $gDaysInMonth = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy)
        + intdiv($gy2 + 3, 4)
        - intdiv($gy2 + 99, 100)
        + intdiv($gy2 + 399, 400)
        + $gd + $gDaysInMonth[$gm - 1];

    $jy = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }

    $formatted = sprintf('%04d/%02d/%02d %s', $jy, $jm, $jd, date('H:i', $timestamp));
    return strtr($formatted, ['0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹']);
}

$uid = (int) Auth::id();
$pdo = Database::connection();
$csrf = Csrf::token();
$pendingReviewQuery = $pdo->prepare("SELECT COUNT(*) FROM accompaniment_agreements a LEFT JOIN accompaniment_reviews ar ON ar.agreement_id=a.id AND ar.reviewer_id=a.requester_id WHERE a.requester_id=? AND a.status='completed' AND ar.id IS NULL");
$pendingReviewQuery->execute([$uid]);
$hasPendingReview = (int)$pendingReviewQuery->fetchColumn() > 0;

$requestQuery = $pdo->prepare(
    'SELECT r.id AS request_id, r.request_code, r.created_at AS request_created_at, r.notes, r.closed_at,
            m.id AS movement_id, m.direction, m.origin_label, m.destination_label, m.origin_latitude, m.origin_longitude, m.destination_latitude, m.destination_longitude,
            m.departure_at, m.people_count, m.status, m.expires_at
     FROM accompaniment_requests r
     JOIN accompaniment_movements m ON m.request_id = r.id
     WHERE r.requester_id = ?
     ORDER BY r.created_at DESC, m.departure_at ASC'
);
$requestQuery->execute([$uid]);
$movements = $requestQuery->fetchAll();

$requests = [];
foreach ($movements as $movement) {
    $requestId = (int) $movement['request_id'];
    if (!isset($requests[$requestId])) {
        $requests[$requestId] = [
            'request_id' => $requestId,
            'request_code' => (string) $movement['request_code'],
            'created_at' => (string) $movement['request_created_at'],
            'notes' => (string) ($movement['notes'] ?? ''),
            'movements' => [],
        ];
    }
    $requests[$requestId]['movements'][] = $movement;
}

$summary = [
    'total' => count($movements),
    'open' => 0,
    'active' => 0,
    'completed' => 0,
];
foreach ($movements as $movement) {
    if ($movement['status'] === 'open') {
        $summary['open']++;
    } elseif (in_array($movement['status'], ['agreed', 'in_progress', 'awaiting_confirmation'], true)) {
        $summary['active']++;
    } elseif ($movement['status'] === 'completed') {
        $summary['completed']++;
    }
}

$interestQuery = $pdo->prepare(
    "SELECT i.id, i.status, i.message, u.first_name, u.last_name,
            v.manufacturer, v.model, v.color, v.plate_part_1, v.plate_part_2,
            v.plate_part_3, v.plate_region, v.seat_capacity
     FROM movement_interests i
     JOIN users u ON u.id = i.helper_id
     JOIN user_vehicles v ON v.id = i.vehicle_id
     WHERE i.movement_id = ?
     ORDER BY i.created_at"
);
$agreementQuery = $pdo->prepare(
    "SELECT a.*, u.first_name, u.last_name, u.mobile,
            v.manufacturer, v.model, v.color, v.plate_part_1,
            v.plate_part_2, v.plate_part_3, v.plate_region, u.avatar_path,
            EXISTS (SELECT 1 FROM accompaniment_reviews ar WHERE ar.agreement_id=a.id AND ar.reviewer_id=a.requester_id) AS requester_reviewed,
            (SELECT ar.rating FROM accompaniment_reviews ar WHERE ar.agreement_id=a.id AND ar.reviewer_id=a.requester_id LIMIT 1) AS requester_rating,
            (SELECT ar.good_manner FROM accompaniment_reviews ar WHERE ar.agreement_id=a.id AND ar.reviewer_id=a.requester_id LIMIT 1) AS reviewed_good_manner,
            (SELECT ar.clean_vehicle FROM accompaniment_reviews ar WHERE ar.agreement_id=a.id AND ar.reviewer_id=a.requester_id LIMIT 1) AS reviewed_clean_vehicle,
            (SELECT ar.punctual FROM accompaniment_reviews ar WHERE ar.agreement_id=a.id AND ar.reviewer_id=a.requester_id LIMIT 1) AS reviewed_punctual,
            (SELECT ar.trustworthy FROM accompaniment_reviews ar WHERE ar.agreement_id=a.id AND ar.reviewer_id=a.requester_id LIMIT 1) AS reviewed_trustworthy,
            (SELECT ar.kind_companion FROM accompaniment_reviews ar WHERE ar.agreement_id=a.id AND ar.reviewer_id=a.requester_id LIMIT 1) AS reviewed_kind_companion,
            (SELECT ar.comfortable_temperature FROM accompaniment_reviews ar WHERE ar.agreement_id=a.id AND ar.reviewer_id=a.requester_id LIMIT 1) AS reviewed_comfortable_temperature
     FROM accompaniment_agreements a
     JOIN users u ON u.id = a.helper_id
     JOIN movement_interests i ON i.id = a.interest_id
     JOIN user_vehicles v ON v.id = i.vehicle_id
     WHERE a.movement_id = ? AND a.requester_id = ? AND a.status IN ('agreed','in_progress','completed')
     ORDER BY a.id DESC LIMIT 1"
);

$statusLabels = [
    'open' => 'در انتظار همراه‌یار',
    'awaiting_confirmation' => 'در انتظار تأیید',
    'agreed' => 'توافق‌شده',
    'in_progress' => 'در حال همراهی',
    'completed' => 'پایان‌یافته',
    'cancelled' => 'لغوشده',
    'expired' => 'مهلت پاسخ پایان‌یافته',
];
$agreementLabels = [
    'agreed' => 'توافق ثبت شده',
    'in_progress' => 'همراهی در جریان است',
    'completed' => 'همراهی پایان یافته',
    'cancelled' => 'توافق لغو شده',
];

$flash = $_SESSION['action_flash'] ?? null;
unset($_SESSION['action_flash']);
$noticeQuery = $pdo->prepare("SELECT n.id,n.title,n.body,n.created_at,n.related_type,n.related_id,
    CASE WHEN n.related_type='movement' THEN m.id WHEN n.related_type='agreement' THEN a.movement_id ELSE NULL END AS movement_id,
    m.request_id
    FROM notifications n
    LEFT JOIN accompaniment_agreements a ON n.related_type='agreement' AND a.id=n.related_id
    LEFT JOIN accompaniment_movements m ON m.id=CASE WHEN n.related_type='movement' THEN n.related_id WHEN n.related_type='agreement' THEN a.movement_id ELSE NULL END
    WHERE n.user_id=? ORDER BY n.id DESC LIMIT 30");
$noticeQuery->execute([$uid]);
$notices = $noticeQuery->fetchAll();
$noticesByRequest = [];
foreach ($notices as $notice) {
    $noticeRequestId = (int) ($notice['request_id'] ?? 0);
    if ($noticeRequestId > 0) $noticesByRequest[$noticeRequestId][] = $notice;
}
$bellNotifications = array_map(static function (array $notice): array {
    $requestId = (int) ($notice['request_id'] ?? 0);
    $movementId = (int) ($notice['movement_id'] ?? 0);
    return [
        'title' => (string) $notice['title'],
        'body' => (string) $notice['body'],
        'date' => request_jalali_datetime((string) $notice['created_at']),
        'href' => $requestId > 0 ? '/requests/index.php#request-' . $requestId . ($movementId > 0 ? '-movement-' . $movementId : '') : '/requests/index.php',
    ];
}, $notices);

$firstName = (string) ($pdo->query('SELECT first_name FROM users WHERE id = ' . $uid)->fetchColumn() ?: 'همراه‌جو');
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#8f1424">
<meta name="description" content="مدیریت درخواست‌های همراهی و بررسی اعلام آمادگی همراه‌یاران.">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="manifest" href="../manifest.webmanifest">
<title>درخواست‌های من | پرچم سرخ</title>
<link rel="icon" href="../assets/icons/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/css/requests-list.css?v=20261202-payment-review-r1">
<link rel="manifest" href="/manifest.webmanifest"><link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/icons/icon.svg"><meta name="theme-color" content="#a8172a"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="stylesheet" href="/assets/css/app-shell.css?v=20261202-notification-bell-r1">
</head>
<body data-app-auth="<?= (int) Auth::check() ?>" data-app-roles="<?= e(implode(',', Auth::roles())) ?>">
<div class="page-shell">
<header class="topbar">
    <a class="brand" href="../index.php" aria-label="صفحه اصلی پرچم سرخ">
        <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="brand-copy"><strong>پرچم سرخ</strong><small>پنل همراه‌جو</small></span>
    </a>

</header>
<div class="dock-logout-source" hidden><form method="post" action="../auth/logout.php"><input type="hidden" name="_token" value="<?= e($csrf) ?>"><button class="dock-logout-button" type="submit">خروج</button></form></div>

<main class="content">
    <section class="page-heading">
        <div>
            <div class="eyebrow"><span></span> پنل همراه‌جو</div>
            <h1>درخواست‌های من</h1>
            <p>درخواست‌ها، اعلام آمادگی‌ها و توافق‌های خودت را از این بخش پیگیری کن.</p>
        </div>
        <?php if ($hasPendingReview): ?><span class="new-request is-disabled" aria-disabled="true">ابتدا امتیاز همراهی قبلی را ثبت کن</span><?php else: ?><a class="new-request" href="./create.php">＋ ثبت درخواست همراهی</a><?php endif; ?>
        <a class="new-request" href="../profile/vehicle.php?panel=seeker">تنظیمات پروفایل و جنسیت</a>
    </section>

    <aside class="pwa-ios-tip" id="pwa-ios-tip" hidden><span class="pwa-tip-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 16V3m0 0L8 7m4-4 4 4M5 13v7h14v-7"/></svg></span><p><strong>پرچم سرخ را به صفحه اصلی اضافه کن</strong><small>در منوی اشتراک‌گذاری مرورگر، گزینه «افزودن به صفحه اصلی» را انتخاب کن.</small></p></aside>

    <section class="summary-grid" aria-label="خلاصه درخواست‌ها">
        <article class="summary-card"><span class="summary-icon total">↔</span><div><strong><?= number_format($summary['total']) ?></strong><small>کل حرکت‌های ثبت‌شده</small></div></article>
        <article class="summary-card"><span class="summary-icon waiting">◷</span><div><strong><?= number_format($summary['open']) ?></strong><small>در انتظار همراه‌یار</small></div></article>
        <article class="summary-card"><span class="summary-icon response">◎</span><div><strong><?= number_format($summary['active']) ?></strong><small>در حال هماهنگی یا اجرا</small></div></article>
        <article class="summary-card"><span class="summary-icon done">✓</span><div><strong><?= number_format($summary['completed']) ?></strong><small>همراهی پایان‌یافته</small></div></article>
    </section>

    <?php if (is_array($flash) && isset($flash['message'])): ?>
        <div class="action-message <?= ($flash['type'] ?? '') === 'success' ? 'is-success' : 'is-error' ?>" role="status"><?= e((string) $flash['message']) ?></div>
        <script>window.addEventListener('DOMContentLoaded',()=>window.alert(<?= json_encode((string)$flash['message'], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>));</script>
    <?php endif; ?>

    <section class="requests-section">
        <div class="section-top">
            <div><h2>فهرست درخواست‌ها</h2><p>هر حرکت رفت یا برگشت وضعیت و توافق مستقل دارد.</p></div>
            <span class="count-pill"><?= number_format(count($requests)) ?> درخواست</span>
        </div>

        <?php
            $tabCounts = ['ongoing' => 0, 'confirmed' => 0, 'cancelled' => 0, 'closed' => 0];
            foreach ($requests as $tabRequest) {
                $tabStatuses = array_unique(array_map(static fn(array $item): string => (string) $item['status'], $tabRequest['movements']));
                $hasActive = (bool) array_intersect($tabStatuses, ['open','awaiting_confirmation','agreed','in_progress']);
                $hasCancelled = in_array('cancelled', $tabStatuses, true);
                if ($hasActive) {
                    if (array_intersect($tabStatuses, ['open','awaiting_confirmation'])) $tabCounts['ongoing']++;
                    if (array_intersect($tabStatuses, ['agreed','in_progress','completed'])) $tabCounts['confirmed']++;
                    if ($hasCancelled) $tabCounts['cancelled']++;
                } elseif ($hasCancelled) $tabCounts['cancelled']++;
                else $tabCounts['closed']++;
            }
        ?>
        <div class="request-tabs" role="tablist" aria-label="فیلتر وضعیت درخواست‌ها">
            <button class="request-tab is-active" type="button" role="tab" aria-selected="true" data-request-filter="ongoing">درجریان <span><?= number_format($tabCounts['ongoing']) ?></span></button>
            <button class="request-tab" type="button" role="tab" aria-selected="false" data-request-filter="confirmed">تأییدشده <span><?= number_format($tabCounts['confirmed']) ?></span></button>
            <button class="request-tab" type="button" role="tab" aria-selected="false" data-request-filter="cancelled">لغوشده <span><?= number_format($tabCounts['cancelled']) ?></span></button>
            <button class="request-tab" type="button" role="tab" aria-selected="false" data-request-filter="closed">بسته‌شده <span><?= number_format($tabCounts['closed']) ?></span></button>
        </div>
        <p class="request-filter-empty" hidden>در این بخش درخواستی وجود ندارد.</p>

        <?php if ($requests === []): ?>
            <div class="empty-state">
                <span>↗</span>
                <strong>هنوز درخواستی ثبت نکرده‌ای</strong>
                <small>با ثبت مبدأ، مقصد و زمان حرکت، درخواستت را برای همراه‌یاران واجد شرایط ارسال کن.</small>
                <?php if ($hasPendingReview): ?><span class="new-request is-disabled" aria-disabled="true">ابتدا امتیاز همراهی قبلی را ثبت کن</span><?php else: ?><a class="new-request" href="./create.php">ثبت اولین درخواست</a><?php endif; ?>
            </div>
        <?php else: ?>
            <div class="request-list">
            <?php foreach ($requests as $request): ?>
                <?php $canCancelRequest = false; foreach ($request['movements'] as $requestMovement) { if (in_array((string) $requestMovement['status'], ['open','awaiting_confirmation','agreed','in_progress'], true)) { $canCancelRequest = true; break; } } ?>
                <?php
                    $requestTabStatuses = array_unique(array_map(static fn(array $item): string => (string) $item['status'], $request['movements']));
                    $requestTabKeys = [];
                    $requestHasActive = (bool) array_intersect($requestTabStatuses, ['open','awaiting_confirmation','agreed','in_progress']);
                    $requestHasCancelled = in_array('cancelled', $requestTabStatuses, true);
                    $requestIsCancelled = !$requestHasActive && $requestHasCancelled;
                    $requestIsClosed = !$requestHasActive && !$requestHasCancelled;
                    if ($requestIsCancelled) $requestTabKeys[] = 'cancelled';
                    elseif ($requestIsClosed) $requestTabKeys[] = 'closed';
                    else {
                        if (array_intersect($requestTabStatuses, ['open','awaiting_confirmation'])) $requestTabKeys[] = 'ongoing';
                        if (array_intersect($requestTabStatuses, ['agreed','in_progress','completed'])) $requestTabKeys[] = 'confirmed';
                        if ($requestHasCancelled) $requestTabKeys[] = 'cancelled';
                    }
                ?>
                <article class="request-card" id="request-<?= (int) $request['request_id'] ?>" data-request-status="<?= e(implode(' ', $requestTabKeys)) ?>">
                    <div class="request-card-head">
                        <div class="request-identity">
                            <span class="request-symbol">↗</span>
                            <div>
                                <strong><?= e($request['request_code']) ?></strong>
                                <small>ثبت‌شده در <?= e(request_jalali_datetime($request['created_at'])) ?></small>
                            </div>
                        </div>
                        <span class="request-kind-label"><?= $requestIsCancelled ? 'لغوشده' : ($requestIsClosed ? 'بسته‌شده' : (count($request['movements']) === 2 ? 'رفت و برگشت' : 'یک حرکت')) ?></span>
                    </div>

                    <?php if ($canCancelRequest): ?>
                        <form method="post" action="../actions/accompaniment.php" class="agreement-form cancel-request-form" onsubmit="return confirm('از لغو تمام حرکت‌های فعال این درخواست مطمئنی؟');">
                            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="action" value="cancel_request">
                            <input type="hidden" name="request_id" value="<?= (int) $request['request_id'] ?>">
                            <button type="submit" class="cancel-request-button">لغو درخواست</button>
                        </form>
                    <?php endif; ?>
                    <div class="movement-list">
                    <?php foreach ($request['movements'] as $movement): ?>
                        <?php
                            $movementId = (int) $movement['movement_id'];
                            $status = (string) $movement['status'];
                            $directionLabel = $movement['direction'] === 'out' ? 'حرکت رفت' : 'حرکت برگشت';
                            $interestQuery->execute([$movementId]);
                            $interests = $interestQuery->fetchAll();
                            $agreementQuery->execute([$movementId, $uid]);
                            $agreement = $agreementQuery->fetch();
                        ?>
                        <section class="movement-row" id="request-<?= (int) $request['request_id'] ?>-movement-<?= (int) $movement['movement_id'] ?>">
                            <div class="movement-top">
                                <div class="movement-name"><span class="direction-icon"><?= $movement['direction'] === 'out' ? '↗' : '↙' ?></span><strong><?= e($directionLabel) ?></strong></div>
                                <span class="status status-<?= e($status) ?>"><?= e($statusLabels[$status] ?? 'نامشخص') ?></span>
                            </div>
                            <div class="route">
                                <div><small>مبدأ</small><strong><?= e((string) $movement['origin_label']) ?></strong></div>
                                <span class="route-arrow">←</span>
                                <div><small>مقصد</small><strong><?= e((string) $movement['destination_label']) ?></strong></div>
                            </div>
                            <div class="movement-meta">
                                <span>زمان حرکت: <b><?= e(request_jalali_datetime((string) $movement['departure_at'])) ?></b></span>
                                <span>تعداد همراه‌جویان: <b><?= (int) $movement['people_count'] ?> نفر</b></span>
                            </div>

                            <?php if ($status === 'open'): ?>
                                <div class="interest-section">
                                    <div class="subsection-heading"><h3>اعلام آمادگی همراه‌یاران</h3><span><?= count($interests) ?> مورد</span></div>
                                    <?php if ($interests === []): ?>
                                        <p class="inline-empty">هنوز همراه‌یاری برای این حرکت اعلام آمادگی نکرده است.</p>
                                    <?php else: ?>
                                        <div class="interest-list">
                                        <?php foreach ($interests as $interest): ?>
                                            <article class="interest-card">
                                                <div class="interest-person">
                                                    <strong><?= e((string) $interest['first_name'] . ' ' . (string) $interest['last_name']) ?></strong>
                                                    <span><?= e(trim((string) $interest['manufacturer'] . ' ' . (string) $interest['model'] . ' ' . (string) $interest['color'])) ?></span>
                                                    <small>ظرفیت خودرو: <?= (int) $interest['seat_capacity'] ?> نفر</small>
                                                </div>
                                                <?php if (!empty($interest['message'])): ?><p class="interest-message"><?= e((string) $interest['message']) ?></p><?php endif; ?>
                                                <?php if ($interest['status'] === 'pending'): ?>
                                                    <form method="post" action="../actions/accompaniment.php" class="confirm-interest-form">
                                                        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                                        <input type="hidden" name="action" value="confirm">
                                                        <input type="hidden" name="interest_id" value="<?= (int) $interest['id'] ?>">
                                                        <button type="submit" class="confirm-button">تأیید همراه‌یار و ثبت توافق</button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="accepted-label">اعلام آمادگی تأیید شده</span>
                                                <?php endif; ?>
                                            </article>
                                        <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (is_array($agreement)): ?>
                                <section class="agreement-panel">
                                    <div class="subsection-heading"><h3>توافق همراهی</h3><span><?= e($agreementLabels[(string) $agreement['status']] ?? 'ثبت‌شده') ?></span></div>
                                    <div class="agreement-person-photo"><?php if (!empty($agreement['avatar_path'])): ?><img src="<?= e((string) $agreement['avatar_path']) ?>" alt="عکس همراه‌یار"><?php else: ?><span>عکس پروفایل ثبت نشده</span><?php endif; ?></div>
                                    <div class="agreement-details">
                                        <p><small>همراه‌یار</small><strong><?= e((string) $agreement['first_name'] . ' ' . (string) $agreement['last_name']) ?></strong></p>
                                        <p><small>خودرو</small><strong><?= e(trim((string) $agreement['manufacturer'] . ' ' . (string) $agreement['model'] . ' ' . (string) $agreement['color'])) ?></strong></p>
                                        <p><small>پلاک</small><strong><?= e((string) $agreement['plate_part_1'] . '-' . (string) $agreement['plate_part_2'] . '-' . (string) $agreement['plate_part_3'] . '-' . (string) $agreement['plate_region']) ?></strong></p>
                                        <p><small>شماره تماس</small><strong><a href="tel:<?= e((string) $agreement['mobile']) ?>" dir="ltr"><?= e((string) $agreement['mobile']) ?></a></strong></p>
                                    </div>
                                    <?php if (in_array($agreement['status'], ['agreed','in_progress'], true)): ?>
                                        <div class="route-nav-actions">
                                            <a target="_blank" rel="noopener" href="https://nshn.ir/?destination=<?=rawurlencode((string)$movement['origin_latitude'].','.(string)$movement['origin_longitude'])?>">مسیریابی تا همراه‌جو</a>
                                            <?php if ($movement['destination_latitude'] !== null && $movement['destination_longitude'] !== null): ?>
                                            <a target="_blank" rel="noopener" href="https://nshn.ir/?destination=<?= rawurlencode((string) $movement['destination_latitude'] . ',' . (string) $movement['destination_longitude']) ?>">مسیریابی تا مقصد این حرکت</a>
                                            <?php endif; ?>
                                        </div>
                                        <?php $chatQuery=$pdo->prepare("SELECT c.id,c.message,c.sender_id,c.created_at,u.first_name FROM accompaniment_chat_messages c JOIN users u ON u.id=c.sender_id WHERE c.agreement_id=? ORDER BY c.id ASC LIMIT 100");$chatQuery->execute([(int)$agreement['id']]);$chatRows=$chatQuery->fetchAll();$lastChatId=$chatRows?(int)end($chatRows)['id']:0; ?>
                                        <div class="chat-panel" data-agreement-id="<?=(int)$agreement['id']?>" data-csrf="<?=e($csrf)?>" data-user-id="<?=$uid?>" data-last-id="<?=$lastChatId?>"><h4>گفت‌وگوی هماهنگی با همراه‌یار</h4><div class="chat-quick-messages" aria-label="پیام‌های آماده"></div><div class="chat-messages">
                                        <?php foreach($chatRows as $chatMessage): ?>
                                            <div class="chat-message <?=((int)$chatMessage['sender_id']===$uid?'mine':'')?>" data-message-id="<?=(int)$chatMessage['id']?>"><?=e((string)$chatMessage['message'])?><small><?=e((string)$chatMessage['first_name'])?> · <?=e((string)$chatMessage['created_at'])?></small></div>
                                        <?php endforeach; ?>
                                        </div><form class="chat-compose"><input name="message" maxlength="1000" required placeholder="پیام دلخواه برای همراه‌یار..."><button type="submit">ارسال پیام</button></form></div>
                                    <?php endif; ?>
                                    <?php if ($agreement['status'] === 'completed'): ?>
                                        <div class="agreement-actions">
                                            <?php if (!(bool) $agreement['requester_reviewed']): ?>
                                            <form method="post" action="../actions/accompaniment.php" class="agreement-form review-form payment-review-form" data-payment-review>
                                                <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="action" value="review">
                                                <input type="hidden" name="agreement_id" value="<?= (int) $agreement['id'] ?>">
                                                <label>وضعیت پرداخت هزینه همراهی</label>
                                                <div class="payment-choice-group">
                                                    <label><input type="radio" name="payment_choice" value="paid" required><span>مبلغ داوطلبانه پرداخت‌شده</span></label>
                                                    <label><input type="radio" name="payment_choice" value="not_paid" required><span>هزینه‌ای پرداخت نکردم</span></label>
                                                </div>
                                                <div class="voluntary-support-note" data-voluntary-support hidden>
                                                    <strong>همراه گرامی 🌹</strong>
                                                    <p>سامانه «پرچم سرخ» خدمتی رایگان، داوطلبانه و بشردوستانه است و هیچ هزینه‌ای برای ثبت یا انجام سفر از شما دریافت نمی‌شود.</p>
                                                    <p>اگر تمایل دارید در ادامه فعالیت این مجموعه و خدمت‌رسانی به هم‌وطنان سهیم باشید، می‌توانید کمک مالی خود را کاملاً داوطلبانه به شماره کارت زیر واریز فرمایید:</p>
                                                    <strong class="voluntary-card-number" dir="ltr">۶۲۸۰ ۲۳۱۵ ۷۷۷۵ ۷۷۷۵</strong>
                                                    <small>از همراهی، اعتماد و مهربانی شما صمیمانه سپاسگزاریم. ❤️</small>
                                                </div>
                                                <div class="payment-amount-box" hidden>
                                                    <label>مبلغ پرداخت‌شده به تومان<input class="payment-amount" type="text" inputmode="numeric" name="amount" maxlength="10" autocomplete="off" placeholder="مثلاً ۵۰۰۰۰"></label>
                                                    <small class="payment-amount-words" aria-live="polite">مبلغ به حروف: —</small>
                                                </div>
                                                <label>امتیاز کلی راننده از ۱ تا ۵ ستاره<select name="rating" required><option value="" selected disabled>انتخاب ستاره</option><?php for ($rating = 5; $rating >= 1; $rating--): ?><option value="<?= $rating ?>"><?= str_repeat('★', $rating) ?> (<?= $rating ?>)</option><?php endfor; ?></select></label>
                                                <fieldset class="review-attributes"><legend>ویژگی‌های همراه‌یار</legend>
                                                    <label class="review-attribute"><input type="checkbox" name="attributes[good_manner]" value="1"><span class="review-attribute-icon icon-kind" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/><path d="m9 12 2 2 4-4"/></svg></span><span>خوش‌اخلاق</span></label>
                                                    <label class="review-attribute"><input type="checkbox" name="attributes[clean_vehicle]" value="1"><span class="review-attribute-icon icon-clean" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/><path d="m19 15 .9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15Z"/></svg></span><span>خودروی تمیز</span></label>
                                                    <label class="review-attribute"><input type="checkbox" name="attributes[punctual]" value="1"><span class="review-attribute-icon icon-time" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/></svg></span><span>وقت‌شناس</span></label>
                                                    <label class="review-attribute"><input type="checkbox" name="attributes[trustworthy]" value="1"><span class="review-attribute-icon icon-trust" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 19 6v5c0 4.5-3 7.8-7 10-4-2.2-7-5.5-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg></span><span>قابل اعتماد</span></label>
                                                    <label class="review-attribute"><input type="checkbox" name="attributes[kind_companion]" value="1"><span class="review-attribute-icon icon-help" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/><path d="M12 9v5m-2.5-2.5h5"/></svg></span><span>همراه نیکوکار</span></label>
                                                    <label class="review-attribute"><input type="checkbox" name="attributes[comfortable_temperature]" value="1"><span class="review-attribute-icon icon-comfort" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3v10.5a4 4 0 1 0 3 3.8V3a3 3 0 0 0-6 0v14.3"/><path d="M12 8h3"/></svg></span><span>ماشین خوش‌دما</span></label>
                                                </fieldset>
                                                <label>نظر اختیاری<input name="comment" maxlength="1000" placeholder="تجربه‌ات را بنویس"></label>
                                                <button type="submit">ثبت امتیاز و وضعیت پرداخت</button>
                                            </form>
                                            <?php else: ?>
                                                <div class="payment-saved-note">وضعیت پرداخت: <?= $agreement['requester_payment_status']==='paid' ? 'مبلغ داوطلبانه پرداخت‌شده' : ($agreement['requester_payment_status']==='not_paid' ? 'هزینه‌ای پرداخت نشده است' : 'در نسخه قبلی ثبت نشده') ?><?php if($agreement['requester_payment_status']==='paid'): ?> — <?=number_format((int)$agreement['received_amount'])?> تومان · <?= $agreement['payment_confirmation_status']==='confirmed' ? 'دریافت توسط همراه‌یار تأیید شد' : ($agreement['payment_confirmation_status']==='disputed' ? 'همراه‌یار دریافت مبلغ را تأیید نکرد' : 'در انتظار تأیید همراه‌یار') ?><?php endif; ?></div>
                                                <div class="reviewed-note"><strong>امتیاز ثبت‌شده شما</strong><div class="saved-review-stars"><?= str_repeat('★', (int) $agreement['requester_rating']) ?><?= str_repeat('☆', 5 - (int) $agreement['requester_rating']) ?></div><p>ویژگی‌های انتخاب‌شده: <?php $savedTraits=[]; foreach (['reviewed_good_manner'=>'خوش‌اخلاق','reviewed_clean_vehicle'=>'خودروی تمیز','reviewed_punctual'=>'وقت‌شناس','reviewed_trustworthy'=>'قابل اعتماد','reviewed_kind_companion'=>'همراه نیکوکار','reviewed_comfortable_temperature'=>'ماشین خوش‌دما'] as $field=>$label) { if (!empty($agreement[$field])) $savedTraits[]=$label; } echo e($savedTraits ? implode('، ',$savedTraits) : 'ویژگی خاصی انتخاب نشده است'); ?></p><small>ثبت امتیاز این همراهی نهایی شده و دیگر قابل ویرایش نیست.</small></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </section>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                    </div>

                    <?php if (!empty($noticesByRequest[(int) $request['request_id']])): ?>
                        <section class="request-notifications" aria-label="اعلان‌های این درخواست">
                            <h3>اعلان‌های این درخواست</h3>
                            <?php foreach ($noticesByRequest[(int) $request['request_id']] as $requestNotice): ?>
                                <article class="notification-item"><span class="notification-icon">●</span><div><strong><?= e((string) $requestNotice['title']) ?></strong><p><?= e((string) $requestNotice['body']) ?></p><small><?= e(request_jalali_datetime((string) $requestNotice['created_at'])) ?></small></div></article>
                            <?php endforeach; ?>
                        </section>
                    <?php endif; ?>

                    <?php if ($request['notes'] !== ''): ?>
                        <p class="request-notes"><strong>توضیحات درخواست:</strong> <?= e($request['notes']) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="privacy-strip">
        <span>⌑</span>
        <p><strong>حریم خصوصی و توافق:</strong> اطلاعات تماس فقط پس از ثبت توافق در دسترس طرفین قرار می‌گیرد. همراهی داوطلبانه است و پرداخت مبلغ اجباری نیست.</p>
    </div>
</main>

<footer class="footer"><span>پرچم سرخ</span><span>همراهی داوطلبانه، با احترام و اعتماد</span></footer>
</div>
<script type="application/json" id="app-notifications"><?= json_encode($bellNotifications, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<script>
const pwaInstallButton = document.getElementById('pwa-install-button');
const iosInstallTip = document.getElementById('pwa-ios-tip');
let deferredInstallPrompt = null;
const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
const isIosDevice = /iphone|ipad|ipod/i.test(window.navigator.userAgent);

if (isIosDevice && !isStandalone && iosInstallTip) iosInstallTip.hidden = false;
window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault();
    deferredInstallPrompt = event;
    if (pwaInstallButton) pwaInstallButton.hidden = false;
});
pwaInstallButton?.addEventListener('click', async () => {
    if (!deferredInstallPrompt) return;
    deferredInstallPrompt.prompt();
    await deferredInstallPrompt.userChoice;
    deferredInstallPrompt = null;
    pwaInstallButton.hidden = true;
});
window.addEventListener('appinstalled', () => {
    if (pwaInstallButton) pwaInstallButton.hidden = true;
});

if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    window.addEventListener('load', () => navigator.serviceWorker.register('../sw.js').catch(() => {}));
}
</script>
<script src="/assets/js/chat-live.js?v=20261202-live-chat-r1" defer></script>
<script src="/assets/js/payment-review.js?v=20261202-payment-review-r1" defer></script>
<script src="/assets/js/app-shell.js?v=20261202-user-profile-r2" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const tabs = [...document.querySelectorAll('[data-request-filter]')];
  const cards = [...document.querySelectorAll('.request-card[data-request-status]')];
  const empty = document.querySelector('.request-filter-empty');
  const applyFilter = key => {
    let visible = 0;
    cards.forEach(card => { const show = (card.dataset.requestStatus || '').split(/\\s+/).includes(key); card.hidden = !show; if (show) visible++; });
    if (empty) empty.hidden = visible !== 0;
    tabs.forEach(tab => { const active = tab.dataset.requestFilter === key; tab.classList.toggle('is-active', active); tab.setAttribute('aria-selected', active ? 'true' : 'false'); });
  };
  tabs.forEach(tab => tab.addEventListener('click', () => applyFilter(tab.dataset.requestFilter)));
  applyFilter('ongoing');
});
</script>
</body>
</html>